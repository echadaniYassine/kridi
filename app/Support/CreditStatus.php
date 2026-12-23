<?php

namespace App\Support;

use App\Enums\TransactionType;
use App\Models\Customer;
use App\Models\Transaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Who is late, by how many days, and who is over their limit.
 *
 * Payments pay back the oldest credits first. So the money still owed is made of the
 * most recent credits, and the oldest of those decides the due date.
 * Needs `balance` on each customer (Customer::withBalance()).
 */
class CreditStatus
{
    public const SOON_DAYS = 3;

    /** @param  Collection<int, Customer>  $customers */
    public static function apply(Collection $customers): Collection
    {
        $owing = $customers->filter(fn (Customer $c) => (float) $c->balance > 0);

        // one query for every customer on the page: their credits, newest first
        $credits = $owing->isEmpty() ? collect() : Transaction::query()
            ->whereIn('customer_id', $owing->pluck('id'))
            ->where('type', TransactionType::Credit)
            ->orderByDesc('occurred_at')->orderByDesc('id')
            ->toBase()
            ->get(['customer_id', 'amount', 'occurred_at'])
            ->groupBy('customer_id');

        return $customers->each(function (Customer $customer) use ($credits) {
            self::fill($customer, $credits->get($customer->id, collect()));
        });
    }

    public static function forOne(Customer $customer): Customer
    {
        if (! isset($customer->balance)) {
            $customer->balance = $customer->balance();
        }

        return self::apply(collect([$customer]))->first();
    }

    private static function fill(Customer $customer, Collection $credits): void
    {
        $balance = (int) round((float) $customer->balance * 100);
        $customer->due_at = null;
        $customer->days_late = 0;
        $customer->credit_status = $balance > 0 ? 'ok' : 'settled';

        $limit = $customer->credit_limit !== null ? (float) $customer->credit_limit : null;
        $customer->limit_used = $limit && $limit > 0 ? round($balance / 100 / $limit * 100) : null;

        if ($balance > 0) {
            // walk back from the newest credit until the unpaid amount is covered
            $left = $balance;
            $oldestUnpaid = null;
            foreach ($credits as $credit) {
                $oldestUnpaid = Carbon::parse($credit->occurred_at);
                $left -= (int) round((float) $credit->amount * 100);
                if ($left <= 0) {
                    break;
                }
            }

            if ($oldestUnpaid) {
                $customer->due_at = $customer->term()->dueDate($oldestUnpaid);
                $today = today();

                if ($customer->due_at->lt($today)) {
                    $customer->credit_status = 'late';
                    $customer->days_late = (int) $customer->due_at->diffInDays($today);
                } elseif ($customer->due_at->lte($today->copy()->addDays(self::SOON_DAYS))) {
                    $customer->credit_status = 'due';
                }
            }
        }

        // being over the limit matters more than an upcoming due date (but less than being late)
        $customer->over_limit = $customer->limit_used !== null && $customer->limit_used > 100;
        if ($customer->over_limit && $customer->credit_status !== 'late') {
            $customer->credit_status = 'over_limit';
        }
    }

    /** Does this customer belong under the "late", "due" or "over_limit" filter? */
    public static function matches(Customer $customer, string $filter): bool
    {
        return $filter === 'over_limit' ? (bool) $customer->over_limit : $customer->credit_status === $filter;
    }

    /** @return array<string, int> */
    public static function counts(Collection $customers): array
    {
        return collect(['late', 'due', 'over_limit'])
            ->mapWithKeys(fn ($f) => [$f => $customers->filter(fn (Customer $c) => self::matches($c, $f))->count()])
            ->all();
    }

    public static function label(Customer $customer): string
    {
        return match ($customer->credit_status) {
            'late' => __('En retard de :days j', ['days' => $customer->days_late]),
            'due' => $customer->due_at->isToday() ? __('Échéance aujourd’hui') : __('Échéance le :date', ['date' => $customer->due_at->translatedFormat('j M')]),
            'over_limit' => __('Plafond dépassé'),
            'ok' => __('À jour'),
            default => __('Soldé'),
        };
    }

    public static function tone(Customer $customer): string
    {
        return match ($customer->credit_status) {
            'late', 'over_limit' => 'text-late',
            'due' => 'text-debt',
            'ok', 'settled' => 'text-pay',
            default => 'text-muted',
        };
    }
}
