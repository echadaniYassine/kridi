<?php

namespace App\Http\Controllers;

use App\Enums\TransactionType;
use App\Models\Customer;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        // One query: each customer's balance (scoped to this shop), then only the ones who owe
        $debt = DB::query()
            ->fromSub(Customer::query()->withBalance(), 'c')
            ->where('balance', '>', 0)
            ->selectRaw('COUNT(*) as debtors, COALESCE(SUM(balance), 0) as total')
            ->first();

        $receivedToday = Transaction::query()
            ->where('type', TransactionType::Payment)
            ->whereDate('occurred_at', today())
            ->sum('amount');

        $receivedMonth = Transaction::query()
            ->where('type', TransactionType::Payment)
            ->where('occurred_at', '>=', now()->startOfMonth())
            ->sum('amount');

        $topDebtors = Customer::query()
            ->withBalance()
            ->orderByDesc('balance')
            ->limit(5)
            ->get()
            ->filter(fn (Customer $customer) => (float) $customer->balance > 0);

        // Last 14 days: credit and payment per day, for the bar chart
        $from = today()->subDays(13);
        $sums = Transaction::query()
            ->where('occurred_at', '>=', $from)
            ->selectRaw('DATE(occurred_at) as day, type, SUM(amount) as total')
            ->groupBy('day', 'type')
            ->get();

        $days = collect(range(0, 13))->map(function (int $offset) use ($from, $sums) {
            $date = $from->copy()->addDays($offset);
            $key = $date->toDateString();
            $pick = fn (TransactionType $type) => (float) ($sums->first(
                fn ($row) => $row->day === $key && $row->type === $type
            )?->total ?? 0);

            return [
                'date' => $date,
                'credit' => $pick(TransactionType::Credit),
                'payment' => $pick(TransactionType::Payment),
            ];
        });

        // Debt split: the 4 biggest debtors, then everyone else
        $top = $topDebtors->take(4);
        $others = max(0, (float) $debt->total - $top->sum(fn ($c) => (float) $c->balance));
        $split = $top->map(fn ($c) => ['label' => $c->name, 'value' => (float) $c->balance])->values();
        if ($others > 0.004) {
            $split->push(['label' => __('Autres clients'), 'value' => $others]);
        }

        $recent = Transaction::query()
            ->with('customer')
            ->latest('occurred_at')
            ->latest('id')
            ->limit(10)
            ->get();

        return view('dashboard', [
            'total' => (string) $debt->total,
            'debtors' => (int) $debt->debtors,
            'receivedToday' => (string) $receivedToday,
            'receivedMonth' => (string) $receivedMonth,
            'topDebtors' => $topDebtors,
            'days' => $days,
            'split' => $split,
            'recent' => $recent,
        ]);
    }
}
