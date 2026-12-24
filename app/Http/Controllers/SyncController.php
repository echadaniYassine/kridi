<?php

namespace App\Http\Controllers;

use App\Actions\RecordOperation;
use App\Enums\TransactionType;
use App\Http\Requests\CustomerRequest;
use App\Models\Customer;
use App\Models\Transaction;
use App\Support\CreditStatus;
use App\Support\Phone;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The offline app talks to the server here (same site, session login, CSRF token):
 * - snapshot: every client with balance and status, so the phone can work without internet
 * - push: what was typed offline (new clients, credits, payments). Each item has a uuid made on the
 *   phone, so sending the same batch twice never records anything twice. Every kridi rule
 *   (blocked client, no advance, subscription, permissions) is checked again here: the phone is never trusted.
 */
class SyncController extends Controller
{
    public const MAX_ITEMS = 200;

    /** The newest operations kept on the phone, so a client's history shows without internet. */
    private const HISTORY = 3000;

    public function snapshot(Request $request): JsonResponse
    {
        $user = $request->user();
        $shop = $user->shop;
        $active = $user->is_admin || $shop->isActive();

        $base = [
            'generated_at' => now()->toIso8601String(),
            'now' => now()->getTimestampMs(), // the phone's clock can't be moved back to stay "paid"
            'locale' => app()->getLocale(), // status labels are in this language
            'csrf' => csrf_token(),
            'user' => ['name' => $user->name],
            'shop' => [
                'name' => $shop->name,
                'active' => $active,
                'paid_until' => $user->is_admin ? null : $shop->paid_until?->toDateString(),
            ],
            'can' => [
                'credit' => $user->can('create', [Transaction::class, TransactionType::Credit]),
                'payment' => $user->can('create', [Transaction::class, TransactionType::Payment]),
                'reports' => $user->can('view-reports'),
            ],
        ];
        if (! $active) {
            return response()->json($base + ['customers' => [], 'totals' => null])->header('Cache-Control', 'no-store');
        }

        // rows added with model events off (imports, seeders) get their sync id now
        foreach ([Customer::class, Transaction::class] as $model) {
            $model::query()->whereNull('uuid')->pluck('id')
                ->each(fn (int $id) => $model::query()->whereKey($id)->update(['uuid' => (string) Str::uuid7()]));
        }
        $customers = CreditStatus::apply(Customer::query()->withBalance()->with('shop')->orderBy('name')->get());
        $history = Transaction::query()->with('creator')->latest('occurred_at')->latest('id')->limit(self::HISTORY)->get()
            ->groupBy('customer_id');

        return response()->json($base + [
            'totals' => $base['can']['reports'] ? [
                'payment_month' => number_format((float) Transaction::query()->where('type', TransactionType::Payment)
                    ->where('occurred_at', '>=', now()->startOfMonth())->sum('amount'), 2, '.', ''),
            ] : null,
            'customers' => $customers->map(fn (Customer $c) => [
                'id' => $c->id,
                'uuid' => $c->uuid,
                'name' => $c->name,
                'phone' => $c->phone_display,
                'address' => $c->address,
                'note' => $c->note,
                'balance' => number_format((float) $c->balance, 2, '.', ''), // display only; the server keeps decimals
                'status' => $c->credit_status,
                'blocked' => (bool) $c->blocked,
                'label' => CreditStatus::label($c),
                'operations' => $history->get($c->id, collect())->map(fn (Transaction $t) => [
                    'uuid' => $t->uuid,
                    'type' => $t->type->value,
                    'amount' => (string) $t->amount,
                    'at' => $t->occurred_at->toIso8601String(),
                    'note' => $t->note,
                    'mine' => $t->created_by === $user->id,
                    'by' => $t->creator?->name,
                ])->values(),
            ])->values(),
        ])->header('Cache-Control', 'no-store');
    }

    public function push(Request $request, RecordOperation $record): JsonResponse
    {
        $data = $request->validate([
            'customers' => ['array', 'max:'.self::MAX_ITEMS],
            'customers.*.uuid' => ['required', 'uuid'],
            'operations' => ['array', 'max:'.self::MAX_ITEMS],
            'operations.*.uuid' => ['required', 'uuid'],
        ]);
        $user = $request->user();
        $results = [];

        foreach ($request->input('customers', []) as $item) {
            $results[] = $this->pushCustomer($request, (array) $item);
        }

        // oldest first, so a payment typed after a credit finds the credit already there
        $operations = collect($request->input('operations', []))->sortBy(fn ($op) => ($op['date'] ?? '').($op['at'] ?? ''));
        foreach ($operations as $item) {
            $results[] = $this->pushOperation($user, (array) $item, $record);
        }

        return response()->json(['results' => $results, 'received' => count($data['customers'] ?? []) + count($data['operations'] ?? [])]);
    }

    private function pushCustomer(Request $request, array $item): array
    {
        $uuid = (string) $item['uuid'];
        if ($existing = Customer::query()->where('uuid', $uuid)->first()) {
            return ['uuid' => $uuid, 'status' => 'duplicate', 'id' => $existing->id];
        }
        $day = Validator::make($item, ['date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today']])->passes() && ! empty($item['date'])
            ? Carbon::createFromFormat('Y-m-d', $item['date'])->startOfDay()
            : today();
        if (! $request->user()->is_admin && ! $request->user()->shop->allows($day)) {
            return ['uuid' => $uuid, 'status' => 'rejected', 'reason' => __('Abonnement terminé : contactez le vendeur de Kridi pour le renouveler.')];
        }

        $clean = fn ($v) => trim((string) preg_replace('/\s+/u', ' ', (string) $v));
        $fields = [
            'first_name' => $clean($item['first_name'] ?? ''),
            'last_name' => $clean($item['last_name'] ?? ''),
            'phone' => Phone::normalize($item['phone'] ?? null),
            'address' => $clean($item['address'] ?? '') ?: null,
            'note' => $clean($item['note'] ?? '') ?: null,
            'whatsapp_consent' => (bool) ($item['whatsapp_consent'] ?? false),
        ];
        $validator = Validator::make($fields, CustomerRequest::rulesFor($request->user()->shop_id));
        if ($validator->fails()) {
            return ['uuid' => $uuid, 'status' => 'rejected', 'reason' => $validator->errors()->first()];
        }

        $customer = new Customer(Arr::except($fields, ['whatsapp_consent']));
        $customer->uuid = $uuid;
        $customer->whatsapp_consent_at = $fields['whatsapp_consent'] ? now() : null;
        $customer->save();

        return ['uuid' => $uuid, 'status' => 'ok', 'id' => $customer->id];
    }

    private function pushOperation($user, array $item, RecordOperation $record): array
    {
        $uuid = (string) $item['uuid'];

        $validator = Validator::make($item, [
            'type' => ['required', 'in:credit,payment'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after_or_equal:'.today()->subDays(60)->toDateString()],
            'note' => ['nullable', 'string', 'max:255'],
            'customer_id' => ['nullable', 'integer'],
            'customer_uuid' => ['nullable', 'uuid'],
        ]);
        if ($validator->fails()) {
            return ['uuid' => $uuid, 'status' => 'rejected', 'reason' => $validator->errors()->first()];
        }

        // the shop scope means a client of another shop is simply "not found"
        $customer = Customer::query()
            ->when($item['customer_uuid'] ?? null, fn ($q, $cu) => $q->where('uuid', $cu), fn ($q) => $q->whereKey($item['customer_id'] ?? 0))
            ->first();
        if (! $customer) {
            return ['uuid' => $uuid, 'status' => 'rejected', 'reason' => __('Client introuvable.')];
        }

        $day = Carbon::createFromFormat('Y-m-d', $item['date']);
        $at = $day->isToday() ? now() : $day->setTime(12, 0);

        try {
            $existed = Transaction::query()->where('uuid', $uuid)->exists();
            $transaction = $record->handle($user, $customer, TransactionType::from($item['type']),
                number_format((float) $item['amount'], 2, '.', ''), $at, $item['note'] ?? null, $uuid);
        } catch (ValidationException $e) {
            return ['uuid' => $uuid, 'status' => 'rejected', 'reason' => collect($e->errors())->flatten()->first()];
        } catch (AuthorizationException) {
            return ['uuid' => $uuid, 'status' => 'rejected', 'reason' => __('Action non autorisée.')];
        }

        return ['uuid' => $uuid, 'status' => $existed ? 'duplicate' : 'ok', 'id' => $transaction->id];
    }
}
