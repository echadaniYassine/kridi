<?php

namespace App\Http\Controllers;

use App\Enums\TransactionType;
use App\Models\Customer;
use App\Models\Transaction;
use App\Support\CreditStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const RANGES = [7, 30, 90];

    public function __invoke(Request $request): View|RedirectResponse
    {
        if ($request->user()->isAdmin()) {
            return redirect()->route('admin.home'); // the admin has their own dashboard
        }

        // Without "Voir les rapports", a cashier gets their own recent work, not the shop's totals
        if (! Gate::allows('view-reports')) {
            return view('dashboard', [
                'reports' => false,
                'recent' => Transaction::query()
                    ->with(['customer', 'creator'])
                    ->where('created_by', $request->user()->id)
                    ->latest('occurred_at')
                    ->latest('id')
                    ->limit(8)
                    ->get(),
            ]);
        }

        $range = in_array((int) $request->query('range'), self::RANGES, true) ? (int) $request->query('range') : 30;

        // One query: each customer's balance (scoped to this shop), then only the ones who owe
        $debt = DB::query()
            ->fromSub(Customer::query()->withBalance(), 'c')
            ->where('balance', '>', 0)
            ->selectRaw('COUNT(*) as debtors, COALESCE(SUM(balance), 0) as total')
            ->first();

        // This month so far vs the same days of last month
        $monthStart = now()->startOfMonth();
        $lastStart = now()->subMonthNoOverflow()->startOfMonth();
        $lastEnd = now()->subMonthNoOverflow();

        $thisMonth = $this->sums($monthStart, now());
        $lastMonth = $this->sums($lastStart, $lastEnd);

        // Recovery rate over the chosen range: how much of the credit given came back
        $rangeStart = today()->subDays($range - 1);
        $inRange = $this->sums($rangeStart, now());

        $topDebtors = Customer::query()
            ->withBalance()
            ->orderByDesc('balance')
            ->limit(6)
            ->get()
            ->filter(fn (Customer $customer) => (float) $customer->balance > 0)
            ->values();

        // Money that is past its due date
        $late = CreditStatus::apply(Customer::query()->withBalance()->with('shop')->get())
            ->filter(fn (Customer $c) => CreditStatus::matches($c, 'late'));

        $recent = Transaction::query()
            ->with(['customer', 'creator'])
            ->latest('occurred_at')
            ->latest('id')
            ->limit(8)
            ->get();

        return view('dashboard', [
            'reports' => true,
            'range' => $range,
            'ranges' => self::RANGES,
            'total' => (string) $debt->total,
            'debtors' => (int) $debt->debtors,
            'lateTotal' => $late->sum(fn (Customer $c) => (float) $c->balance),
            'lateCount' => $late->count(),
            'month' => [
                'credit' => $thisMonth['credit'],
                'payment' => $thisMonth['payment'],
                'creditDelta' => $this->delta($thisMonth['credit'], $lastMonth['credit']),
                'paymentDelta' => $this->delta($thisMonth['payment'], $lastMonth['payment']),
            ],
            'period' => $inRange,
            'recovery' => $inRange['credit'] > 0 ? round($inRange['payment'] / $inRange['credit'] * 100) : null,
            'series' => $this->series($rangeStart, $range),
            'topDebtors' => $topDebtors,
            'recent' => $recent,
        ]);
    }

    /** Credit and payment totals between two moments. */
    private function sums(Carbon $from, Carbon $to): array
    {
        $rows = Transaction::query()
            ->whereBetween('occurred_at', [$from, $to])
            ->selectRaw('type, SUM(amount) as total')
            ->groupBy('type')
            ->toBase()
            ->pluck('total', 'type');

        return [
            'credit' => (float) ($rows[TransactionType::Credit->value] ?? 0),
            'payment' => (float) ($rows[TransactionType::Payment->value] ?? 0),
        ];
    }

    /** % change, or null when there is nothing to compare with. */
    private function delta(float $now, float $before): ?float
    {
        return $before > 0 ? round(($now - $before) / $before * 100, 1) : null;
    }

    /** One point per day: credit and payment totals. */
    private function series(Carbon $from, int $days): Collection
    {
        $rows = Transaction::query()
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

            return [
                'date' => $date,
                'credit' => $pick(TransactionType::Credit),
                'payment' => $pick(TransactionType::Payment),
            ];
        });
    }
}
