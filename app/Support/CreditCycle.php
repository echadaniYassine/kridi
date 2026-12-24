<?php

namespace App\Support;

use App\Enums\TransactionType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * How kridi works in a Moroccan shop: everything taken in a month is paid by the
 * 5th of the next month. A client more than 60 days past that date is blocked. Payments always clear the oldest month first.
 *
 * Given one customer's operations, this tells for each month: what was taken, what is
 * already paid back, and the day it was fully paid (the "receipt" date).
 */
class CreditCycle
{
    /** Days after the end of the month to pay without being late. */
    public const GRACE_DAYS = 5;

    /** Day the credit of the month starting on $month must be paid by (end of that day). */
    public static function dueDate(CarbonImmutable $month): CarbonImmutable
    {
        return $month->startOfMonth()->addMonthNoOverflow()->addDays(self::GRACE_DAYS - 1)->endOfDay();
    }

    /** Days of delay allowed before the client is blocked. */
    public const BLOCK_AFTER_DAYS = 60;

    /** After this moment a client who still owes this month is blocked: more than 60 days past the due date. */
    public static function blockDate(CarbonImmutable $month): CarbonImmutable
    {
        return self::dueDate($month)->addDays(self::BLOCK_AFTER_DAYS);
    }

    /**
     * @param  iterable<object{type: string|TransactionType, amount: string, occurred_at: mixed}>  $operations
     * @return Collection<string, array{month: CarbonImmutable, credit: int, paid: int, left: int, credits: int, paid_at: ?CarbonImmutable, payments: list<array{at: CarbonImmutable, cents: int}>}>
     *                                                                                                                                                                                               keyed "2026-11", oldest first. Amounts in cents (integers, never floats).
     */
    public static function months(iterable $operations): Collection
    {
        $ops = collect($operations)
            ->map(fn ($op) => [
                'type' => $op->type instanceof TransactionType ? $op->type->value : (string) $op->type,
                'cents' => (int) round((float) $op->amount * 100),
                'at' => CarbonImmutable::parse($op->occurred_at),
                'id' => (int) ($op->id ?? 0),
            ])
            ->sortBy([['at', 'asc'], ['id', 'asc']])
            ->values();

        $months = [];
        foreach ($ops->where('type', TransactionType::Credit->value) as $credit) {
            $key = $credit['at']->format('Y-m');
            $months[$key] ??= [
                'month' => $credit['at']->startOfMonth(),
                'credit' => 0, 'paid' => 0, 'left' => 0, 'credits' => 0,
                'paid_at' => null, 'payments' => [],
            ];
            $months[$key]['credit'] += $credit['cents'];
            $months[$key]['left'] += $credit['cents'];
            $months[$key]['credits']++;
        }
        ksort($months);

        // each payment, in the order it happened, fills the oldest month that still owes something
        foreach ($ops->where('type', TransactionType::Payment->value) as $payment) {
            $cents = $payment['cents'];
            foreach ($months as $key => &$month) {
                if ($cents <= 0) {
                    break;
                }
                if ($month['left'] <= 0) {
                    continue;
                }
                $take = min($cents, $month['left']);
                $month['left'] -= $take;
                $month['paid'] += $take;
                $month['payments'][] = ['at' => $payment['at'], 'cents' => $take];
                $cents -= $take;
                if ($month['left'] === 0) {
                    $month['paid_at'] = $payment['at'];
                }
            }
            unset($month);
        }

        return collect($months);
    }

    /**
     * The state of a customer today.
     *
     * @return array{status: string, due_at: ?CarbonImmutable, days_late: int, oldest: ?CarbonImmutable}
     *                                                                                                   status: settled | ok (current month only) | due (inside the 5-day margin) | late | blocked
     */
    public static function state(Collection $months, ?CarbonImmutable $today = null): array
    {
        $now = $today ?? CarbonImmutable::now();
        $oldest = $months->first(fn ($m) => $m['left'] > 0);

        if (! $oldest) {
            return ['status' => 'settled', 'due_at' => null, 'days_late' => 0, 'oldest' => null];
        }

        $due = self::dueDate($oldest['month']);
        $status = match (true) {
            $now->gt(self::blockDate($oldest['month'])) => 'blocked',
            $now->gt($due) => 'late',
            $now->gte($oldest['month']->addMonthNoOverflow()) => 'due', // between the 1st and the 5th
            default => 'ok',
        };

        return [
            'status' => $status,
            'due_at' => $due,
            'days_late' => $now->gt($due) ? (int) $due->startOfDay()->diffInDays($now->startOfDay()) : 0,
            'oldest' => $oldest['month'],
        ];
    }
}
