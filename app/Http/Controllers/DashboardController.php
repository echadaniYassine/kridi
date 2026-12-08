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

        $recent = Transaction::query()
            ->with('customer')
            ->latest('occurred_at')
            ->latest('id')
            ->limit(8)
            ->get();

        return view('dashboard', [
            'total' => (string) $debt->total,
            'debtors' => (int) $debt->debtors,
            'receivedToday' => (string) $receivedToday,
            'recent' => $recent,
        ]);
    }
}