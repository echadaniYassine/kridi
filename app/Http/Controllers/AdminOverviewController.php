<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Models\UserConnection;
use Illuminate\View\View;

/** The admin's home: the business at a glance. */
class AdminOverviewController extends Controller
{
    public function __invoke(): View
    {
        $shops = fn () => Shop::query()->customerShops();

        return view('admin.home', [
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
