<?php

namespace App\Http\Controllers;

use App\Enums\TransactionType;
use App\Models\Shop;
use App\Models\SubscriptionPayment;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserConnection;
use App\Support\DailySeries;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The admin's home: the business at a glance. */
class AdminOverviewController extends Controller
{
    public function __invoke(Request $request): View
    {
        $range = in_array((int) $request->query('range'), [7, 30, 90], true) ? (int) $request->query('range') : 30;
        $from = today()->subDays($range - 1);
        // the whole platform: every shop, not only the admin's own
        $lines = fn () => Transaction::query()->withoutGlobalScope('shop')->where('occurred_at', '>=', $from);

        $series = DailySeries::of($lines(), $from, $range);
        $busiest = $lines()->where('type', TransactionType::Credit->value)
            ->selectRaw('shop_id, SUM(amount) as total')->groupBy('shop_id')->orderByDesc('total')
            ->limit(6)->toBase()->pluck('total', 'shop_id');
        $names = Shop::query()->whereKey($busiest->keys())->pluck('name', 'id');

        $shops = fn () => Shop::query()->customerShops();

        return view('admin.home', [
            'range' => $range,
            'series' => $series,
            'period' => ['credit' => $series->sum('credit'), 'payment' => $series->sum('payment')],
            'busiest' => $busiest->map(fn ($total, $id) => ['name' => $names[$id] ?? '—', 'total' => (float) $total])->values(),
            'stats' => [
                'shops' => $shops()->count(),
                'active' => $shops()->running()->count(),
                'stopped' => $shops()->stopped()->count(),
                'revenue' => (float) SubscriptionPayment::query()->where('created_at', '>=', now()->startOfMonth())->sum('amount'),
                'accounts' => User::query()->where('is_admin', false)->count(),
                'online' => UserConnection::query()->where('last_seen_at', '>=', now()->subDay())->distinct()->count('user_id'),
            ],
            'ending' => $shops()->whereNull('suspended_at')->whereBetween('paid_until', [today(), today()->addDays(7)])->orderBy('paid_until')->get(),
            'payments' => SubscriptionPayment::query()->latest('id')->limit(6)->get()
                ->each(fn ($p) => $p->setRelation('shop', Shop::find($p->shop_id))),
            'connections' => UserConnection::query()->with('user.shop')->whereHas('user', fn ($q) => $q->where('is_admin', false))
                ->latest('last_seen_at')->limit(6)->get(),
        ]);
    }
}
