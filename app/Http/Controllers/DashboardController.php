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
            'recent' => $recent,
        ]);
    }
}
