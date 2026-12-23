<?php

namespace App\Support;

use App\Enums\TransactionType;
use App\Models\ActivityLog;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Everything one team member did over a period: totals, a daily series and the lines.
 * Used by the member page, the CSV export and the PDF report, so the numbers always match.
 * Queries go through the shop scope, so an owner only ever sees their own shop.
 */
class MemberReport
{
    public const RANGES = [7, 30, 90];

    public readonly Carbon $from;

    public readonly Carbon $to;

    public function __construct(public readonly User $member, public readonly int $range)
    {
        $this->from = today()->subDays($range - 1);
        $this->to = now();
    }

    public static function fromRequest(User $member, mixed $range): self
    {
        $range = in_array((int) $range, self::RANGES, true) ? (int) $range : 30;

        return new self($member, $range);
    }

    /** Transactions this member recorded in the period. */
    public function transactions(): Builder
    {
        return Transaction::query()
            ->where('created_by', $this->member->id)
            ->whereBetween('occurred_at', [$this->from, $this->to]);
    }

    /** @return array<string, float|int> */
    public function totals(): array
    {
        $rows = $this->transactions()
            ->selectRaw('type, COUNT(*) as line_count, COALESCE(SUM(amount), 0) as total')
            ->groupBy('type')
            ->toBase()
            ->get()
            ->keyBy('type');

        $credit = $rows[TransactionType::Credit->value] ?? null;
        $payment = $rows[TransactionType::Payment->value] ?? null;

        $edits = ActivityLog::query()
            ->where('user_id', $this->member->id)
            ->whereBetween('created_at', [$this->from, $this->to])
            ->selectRaw('action, COUNT(*) as n')
            ->groupBy('action')
            ->toBase()
            ->pluck('n', 'action');

        return [
            'credit' => (float) ($credit->total ?? 0),
            'creditCount' => (int) ($credit->line_count ?? 0),
            'payment' => (float) ($payment->total ?? 0),
            'paymentCount' => (int) ($payment->line_count ?? 0),
            'customers' => (int) $this->transactions()->distinct()->count('customer_id'),
            'updated' => (int) ($edits['updated'] ?? 0),
            'deleted' => (int) ($edits['deleted'] ?? 0),
        ];
    }

    /** One point per day for the chart. */
    public function series(): Collection
    {
        $rows = $this->transactions()
            ->selectRaw('DATE(occurred_at) as day, type, SUM(amount) as total')
            ->groupBy('day', 'type')
            ->toBase()
            ->get();

        return collect(range(0, $this->range - 1))->map(function (int $offset) use ($rows) {
            $date = $this->from->copy()->addDays($offset);
            $key = $date->toDateString();
            $pick = fn (TransactionType $type) => (float) ($rows->first(
                fn ($row) => $row->day === $key && $row->type === $type->value
            )?->total ?? 0);

            return ['date' => $date, 'credit' => $pick(TransactionType::Credit), 'payment' => $pick(TransactionType::Payment)];
        });
    }

    /** "rapport-amine-30j-2026-12-23" */
    public function fileName(string $extension): string
    {
        $name = str($this->member->name)->slug()->value() ?: 'membre-'.$this->member->id;

        return 'rapport-'.$name.'-'.$this->range.'j-'.now()->format('Y-m-d').'.'.$extension;
    }
}
