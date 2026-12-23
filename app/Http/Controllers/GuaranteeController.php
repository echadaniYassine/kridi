<?php

namespace App\Http\Controllers;

use App\Enums\GuaranteeKind;
use App\Enums\GuaranteeStatus;
use App\Enums\Permission;
use App\Enums\TransactionType;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Guarantee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Cheques, LCN and other guarantees customers leave at the shop. */
class GuaranteeController extends Controller
{
    public const FILTERS = ['to_cash', 'pending', 'returned', 'closed'];

    public function index(Request $request): View
    {
        $filter = in_array($request->query('filter'), self::FILTERS, true) ? $request->query('filter') : 'to_cash';
        $soon = today()->addDays(Guarantee::DUE_SOON_DAYS);

        $scopes = [
            'to_cash' => fn ($q) => $q->where('status', GuaranteeStatus::Pending)->whereNotNull('due_date')->whereDate('due_date', '<=', $soon),
            'pending' => fn ($q) => $q->where('status', GuaranteeStatus::Pending),
            'returned' => fn ($q) => $q->where('status', GuaranteeStatus::Returned),
            'closed' => fn ($q) => $q->whereIn('status', [GuaranteeStatus::Cashed, GuaranteeStatus::GivenBack]),
        ];

        $counts = collect($scopes)->map(fn ($scope) => $scope(Guarantee::query())->count());
        $totals = collect($scopes)->only(['to_cash', 'pending'])->map(fn ($scope) => (float) $scope(Guarantee::query())->sum('amount'));

        $guarantees = $scopes[$filter](Guarantee::query())
            ->with(['customer', 'creator'])
            ->when($filter === 'closed', fn ($q) => $q->latest('settled_at'), fn ($q) => $q->orderByRaw('due_date is null')->orderBy('due_date'))
            ->paginate(30)->withQueryString();

        return view('guarantees.index', compact('guarantees', 'filter', 'counts', 'totals'));
    }

    public function create(Customer $customer): View
    {
        $this->authorizeAdd($customer);

        return view('guarantees.create', ['customer' => $customer, 'guarantee' => new Guarantee(['kind' => GuaranteeKind::Cheque])]);
    }

    public function store(Request $request, Customer $customer): RedirectResponse
    {
        $this->authorizeAdd($customer);

        $request->merge(['amount' => ($a = str_replace([' ', "\u{00A0}", "\u{202F}"], '', (string) $request->input('amount'))) === '' ? null : str_replace(',', '.', $a)]);

        $data = $request->validate([
            'kind' => ['required', Rule::enum(GuaranteeKind::class)],
            'amount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'],
            'bank' => ['nullable', 'string', 'max:80'],
            'reference' => ['nullable', 'string', 'max:60'],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ]);

        $guarantee = $customer->guarantees()->make(collect($data)->except('photo')->all());
        $guarantee->shop_id = $customer->shop_id;
        if ($request->hasFile('photo')) {
            $guarantee->photo_path = $this->storePhoto($request->file('photo'), $customer->shop_id);
        }
        $guarantee->save();
        $this->log($guarantee, 'created');

        return redirect()->route('customers.show', $customer)->with('status', __('Garantie enregistrée.'));
    }

    /** The photo is private: only people of the same shop can see it. */
    public function photo(Guarantee $guarantee): StreamedResponse
    {
        Gate::authorize('view', $guarantee->customer);
        abort_unless($guarantee->photo_path && Storage::disk('local')->exists($guarantee->photo_path), 404);

        return Storage::disk('local')->response($guarantee->photo_path, null, [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /** Cashed (optionally recording the payment), bounced, or handed back. */
    public function updateStatus(Request $request, Guarantee $guarantee): RedirectResponse
    {
        Gate::authorize('view', $guarantee->customer);
        abort_unless($request->user()->hasPermission(Permission::TakePayment), 403);
        abort_unless($guarantee->isPending() || $request->input('status') === GuaranteeStatus::GivenBack->value, 422);

        $data = $request->validate([
            'status' => ['required', Rule::in([GuaranteeStatus::Cashed->value, GuaranteeStatus::Returned->value, GuaranteeStatus::GivenBack->value])],
            'record_payment' => ['boolean'],
        ]);
        $status = GuaranteeStatus::from($data['status']);

        DB::transaction(function () use ($request, $guarantee, $status) {
            if ($status === GuaranteeStatus::Cashed && $request->boolean('record_payment') && $guarantee->amount) {
                $payment = $guarantee->customer->transactions()->create([
                    'type' => TransactionType::Payment,
                    'amount' => $guarantee->amount,
                    'occurred_at' => now(),
                    'note' => trim($guarantee->kind->label().' '.$guarantee->reference),
                ]);
                $guarantee->payment_id = $payment->id;
            }

            $guarantee->status = $status;
            $guarantee->settled_at = now();
            $guarantee->settled_by = $request->user()->id;
            $guarantee->save();
        });

        $this->log($guarantee, $status->value);

        return back()->with('status', match ($status) {
            GuaranteeStatus::Cashed => $guarantee->payment_id ? __('Encaissé. Le paiement est enregistré.') : __('Marqué encaissé.'),
            GuaranteeStatus::Returned => __('Marqué impayé. Le client doit toujours ce montant.'),
            default => __('Marqué rendu au client.'),
        });
    }

    public function destroy(Request $request, Guarantee $guarantee): RedirectResponse
    {
        Gate::authorize('view', $guarantee->customer);
        abort_unless($request->user()->hasPermission(Permission::EditDelete), 403);

        $guarantee->delete(); // soft delete; the photo stays until a cleanup
        $this->log($guarantee, 'deleted');

        return back()->with('status', __('Garantie supprimée.'));
    }

    private function authorizeAdd(Customer $customer): void
    {
        Gate::authorize('view', $customer);
        abort_unless(auth()->user()->hasPermission(Permission::TakePayment), 403);
    }

    /**
     * Phone photos are big (3-8 MB). Shrink to 1600 px JPEG so hosting space lasts.
     * Falls back to the original file when GD is missing.
     */
    private function storePhoto(UploadedFile $file, int $shopId): string
    {
        $dir = 'guarantees/'.$shopId;
        $name = $dir.'/'.bin2hex(random_bytes(16)).'.jpg';

        $source = function_exists('imagecreatefromstring') ? @imagecreatefromstring((string) file_get_contents($file->getRealPath())) : false;
        if (! $source) {
            return $file->store($dir, 'local');
        }

        [$w, $h] = [imagesx($source), imagesy($source)];
        $scale = min(1, 1600 / max($w, $h));
        $image = imagescale($source, max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale)));

        ob_start();
        imagejpeg($image, null, 78);
        Storage::disk('local')->put($name, (string) ob_get_clean());

        return $name;
    }

    private function log(Guarantee $guarantee, string $action): void
    {
        ActivityLog::create([
            'shop_id' => $guarantee->shop_id,
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => 'guarantee',
            'subject_id' => $guarantee->id,
            'properties' => [
                'customer' => $guarantee->customer?->name,
                'kind' => $guarantee->kind->label(),
                'amount' => $guarantee->amount !== null ? (string) $guarantee->amount : null,
            ],
        ]);
    }
}
