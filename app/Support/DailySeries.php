<?php

namespace App\Support;

use App\Enums\TransactionType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** One point per day (credit and payment totals), the data of the area chart. */
class DailySeries
{
    /** @param Builder $transactions already limited to what the viewer may see */
    public static function of(Builder $transactions, Carbon $from, int $days): Collection
    {
        $rows = $transactions
            ->where('occurred_at', '>=', $from)
            ->selectRaw('DATE(occurred_at) as day, type, SUM(amount) as total')
            ->groupBy('day', 'type')
            ->toBase()
            ->get();

        return collect(range(0, $days - 1))->map(function (int $offset) use ($from, $rows) {
            $date = $from->copy()->addDays($offset);
            $key = $date->toDateString();
            $pick = fn (TransactionType $type) => (float) ($rows->first(
                fn ($row) => $row->day === $key && $row->type === $type->value
            )?->total ?? 0);

            return ['date' => $date, 'credit' => $pick(TransactionType::Credit), 'payment' => $pick(TransactionType::Payment)];
        });
    }
}
