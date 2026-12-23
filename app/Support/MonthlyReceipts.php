<?php

namespace App\Support;

use App\Enums\TransactionType;
use App\Models\Customer;
use App\Models\Receipt;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

/**
 * Keeps each client's receipts in line with their operations: one receipt for every month
 * whose kridi is fully paid. Runs after every credit or payment is added, changed or deleted,
 * so a receipt also disappears if the payment that closed the month is deleted.
 */
class MonthlyReceipts
{
    public static function sync(Customer $customer): void
    {
        $operations = Transaction::query()
            ->withoutGlobalScopes()->whereNull('deleted_at')
            ->where('customer_id', $customer->id)
            ->get(['id', 'type', 'amount', 'note', 'occurred_at']);

        $months = CreditCycle::months($operations)->filter(fn ($m) => $m['left'] === 0 && $m['paid_at']);

        DB::transaction(function () use ($customer, $operations, $months) {
            $existing = Receipt::withoutGlobalScopes()->withTrashed()
                ->where('customer_id', $customer->id)->get()
                ->keyBy(fn (Receipt $r) => $r->month->format('Y-m'));

            foreach ($months as $key => $month) {
                $due = CreditCycle::dueDate($month['month']);
                $paidAt = $month['paid_at'];

                $credits = $operations
                    ->filter(fn ($op) => $op->type === TransactionType::Credit && $op->occurred_at->format('Y-m') === $key)
                    ->sortBy([['occurred_at', 'asc'], ['id', 'asc']])
                    ->map(fn ($op) => ['at' => $op->occurred_at->toDateTimeString(), 'amount' => (string) $op->amount, 'note' => $op->note])
                    ->values()->all();

                $receipt = $existing->get($key) ?? new Receipt(['shop_id' => $customer->shop_id, 'month' => $month['month']->toDateString()]);
                $receipt->customer_id = $customer->id;
                $receipt->fill([
                    'shop_id' => $customer->shop_id,
                    'credit_total' => number_format($month['credit'] / 100, 2, '.', ''),
                    'credit_count' => $month['credits'],
                    'due_date' => $due->toDateString(),
                    'paid_at' => $paidAt->toDateTimeString(),
                    'days_late' => $paidAt->gt($due) ? (int) $due->startOfDay()->diffInDays($paidAt->startOfDay()) : 0,
                    'lines' => [
                        'credits' => $credits,
                        'payments' => collect($month['payments'])
                            ->map(fn ($p) => ['at' => $p['at']->toDateTimeString(), 'amount' => number_format($p['cents'] / 100, 2, '.', '')])
                            ->all(),
                    ],
                ]);
                $receipt->deleted_at = null;
                $receipt->save();
            }

            // months that are not fully paid any more (a payment was deleted or changed)
            $paid = $months->keys()->all();
            $existing->filter(fn (Receipt $r, string $key) => ! in_array($key, $paid, true) && ! $r->trashed())
                ->each(fn (Receipt $r) => $r->delete());
        });
    }
}
