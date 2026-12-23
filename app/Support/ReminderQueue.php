<?php

namespace App\Support;

use App\Models\Customer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Who to remind today. A customer reminded in the last few days waits,
 * so nobody gets a message every day.
 */
class ReminderQueue
{
    public const COOLDOWN_DAYS = 3;

    /** @return array{late: Collection, due: Collection, recent: Collection, noPhone: int} */
    public static function build(): array
    {
        $customers = CreditStatus::apply(
            Customer::query()
                ->withBalance()
                ->withMax('reminders as last_reminded_at', 'created_at')
                ->with('shop')
                ->get()
                ->filter(fn (Customer $c) => (float) $c->balance > 0)
                ->values()
        );

        $cutoff = now()->subDays(self::COOLDOWN_DAYS);
        $recent = fn (Customer $c) => $c->last_reminded_at && $c->last_reminded_at > $cutoff;
        $urgent = fn (Customer $c) => in_array($c->credit_status, ['late', 'due'], true) || $c->over_limit;

        $withPhone = $customers->filter(fn (Customer $c) => $c->phone);

        return [
            // most days late first, then biggest balance
            'late' => $withPhone->filter(fn ($c) => ($c->credit_status === 'late' || $c->over_limit) && ! $recent($c))
                ->sortBy([['days_late', 'desc'], [fn ($c) => (float) $c->balance, 'desc']])->values(),
            'due' => $withPhone->filter(fn ($c) => $c->credit_status === 'due' && ! $c->over_limit && ! $recent($c))
                ->sortBy(fn ($c) => $c->due_at)->values(),
            'recent' => $withPhone->filter($recent)->sortByDesc('last_reminded_at')->values(),
            'noPhone' => $customers->filter(fn ($c) => ! $c->phone && $urgent($c))->count(),
        ];
    }

    /** Number shown on the "Relances" menu item (kept one minute). */
    public static function badge(int $shopId): int
    {
        return Cache::remember('reminder-badge-'.$shopId, 60, function () {
            $queue = self::build();

            return $queue['late']->count() + $queue['due']->count();
        });
    }

    public static function forget(int $shopId): void
    {
        Cache::forget('reminder-badge-'.$shopId);
    }
}
