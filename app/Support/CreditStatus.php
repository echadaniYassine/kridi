<?php

namespace App\Support;

use App\Models\Customer;
use App\Models\Transaction;
use Illuminate\Support\Collection;

/**
 * Puts today's credit state on a list of customers, with one query for all of them.
 * The rules themselves live in CreditCycle.
 *
 * Adds to each customer: credit_status (settled|ok|due|late|blocked), due_at, days_late,
 * blocked (true when new credit is refused right now).
 */
class CreditStatus
{
    public const FILTERS = ['late', 'due', 'blocked'];

    /** @param  Collection<int, Customer>  $customers */
    public static function apply(Collection $customers): Collection
    {
        $owing = $customers->filter(fn (Customer $c) => ! array_key_exists('balance', $c->getAttributes()) || (float) $c->balance > 0);

        $operations = $owing->isEmpty() ? collect() : Transaction::query()
            ->whereIn('customer_id', $owing->pluck('id'))
            ->toBase()
            ->get(['id', 'customer_id', 'type', 'amount', 'occurred_at'])
            ->groupBy('customer_id');

        return $customers->each(function (Customer $customer) use ($operations) {
            self::fill($customer, CreditCycle::months($operations->get($customer->id, collect())));
        });
    }

    public static function forOne(Customer $customer): Customer
    {
        if (! array_key_exists('balance', $customer->getAttributes())) {
            $customer->balance = $customer->balance();
        }

        return self::apply(collect([$customer]))->first();
    }

    private static function fill(Customer $customer, Collection $months): void
    {
        $state = CreditCycle::state($months);

        $customer->credit_months = $months;
        $customer->due_at = $state['due_at'];
        $customer->days_late = $state['days_late'];
        $customer->blocked = $state['status'] === 'blocked' && ! $customer->isUnlocked();
        // a client the owner unlocked by hand still shows as late, so reminders keep going
        $customer->credit_status = $state['status'] === 'blocked' && ! $customer->blocked ? 'late' : $state['status'];
    }

    /** Is this customer listed under the "late", "due" or "blocked" filter? Blocked clients are late too. */
    public static function matches(Customer $customer, string $filter): bool
    {
        return match ($filter) {
            'late' => in_array($customer->credit_status, ['late', 'blocked'], true),
            default => $customer->credit_status === $filter,
        };
    }

    /** @return array<string, int> */
    public static function counts(Collection $customers): array
    {
        return collect(self::FILTERS)
            ->mapWithKeys(fn ($f) => [$f => $customers->filter(fn (Customer $c) => self::matches($c, $f))->count()])
            ->all();
    }

    public static function label(Customer $customer): string
    {
        return match ($customer->credit_status) {
            'blocked' => __('Bloqué · :days j de retard', ['days' => $customer->days_late]),
            'late' => __('En retard de :days j', ['days' => $customer->days_late]),
            'due' => __('À payer avant le :date', ['date' => $customer->due_at->translatedFormat('j M')]),
            'ok' => __('À jour'),
            default => __('Soldé'),
        };
    }

    public static function tone(Customer $customer): string
    {
        return match ($customer->credit_status) {
            'late', 'blocked' => 'text-late',
            'due' => 'text-debt',
            default => 'text-pay',
        };
    }
}
