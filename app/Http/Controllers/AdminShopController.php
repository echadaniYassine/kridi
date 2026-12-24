<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use App\Models\SubscriptionPayment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/** Platform admin: every shop, its subscription, and the cash payments you record. */
class AdminShopController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $shops = Shop::query()
            ->with('owner')
            ->withCount(['customers' => fn ($q) => $q->withoutGlobalScopes()->whereNull('deleted_at')])
            ->when($search !== '', fn ($q) => $q->where('name', 'like', '%'.$search.'%')
                ->orWhereHas('owner', fn ($o) => $o->where('email', 'like', '%'.$search.'%')))
            ->orderByRaw('paid_until is null, paid_until asc')
            ->paginate(30)->withQueryString();

        return view('admin.shops', [
            'shops' => $shops,
            'search' => $search,
            'counts' => [
                'all' => Shop::count(),
                'active' => Shop::query()->whereNull('suspended_at')->where(fn ($q) => $q->whereNull('paid_until')->orWhereDate('paid_until', '>=', today()))->count(),
                'ending' => Shop::query()->whereBetween('paid_until', [today(), today()->addDays(7)])->count(),
                'expired' => Shop::query()->where(fn ($q) => $q->whereNotNull('suspended_at')->orWhereDate('paid_until', '<', today()))->count(),
            ],
            'recent' => SubscriptionPayment::query()->with(['recorder'])->latest('id')->limit(10)->get()
                ->each(fn ($p) => $p->setRelation('shop', Shop::find($p->shop_id))),
        ]);
    }

    /** Stop a shop now, or let it work again. */
    public function suspension(Request $request, Shop $shop): RedirectResponse
    {
        $stop = $request->validate(['suspended' => ['required', 'boolean']])['suspended'];
        $shop->forceFill(['suspended_at' => $stop ? now() : null])->save();
        Log::info($stop ? 'Shop suspended' : 'Shop reactivated', ['shop' => $shop->id, 'by' => $request->user()->id]);

        return back()->with('status', $stop ? __(':shop est arrêté.', ['shop' => $shop->name]) : __(':shop peut de nouveau utiliser Kridi.', ['shop' => $shop->name]));
    }

    /** You got paid in cash: record it and move the end date. */
    public function recordPayment(Request $request, Shop $shop): RedirectResponse
    {
        $data = $request->validate([
            'paid_until' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.today()->subYear()->toDateString(), 'before_or_equal:'.today()->addYears(3)->toDateString()],
            'amount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:100000'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $payment = new SubscriptionPayment($data);
        $payment->shop_id = $shop->id;
        $payment->recorded_by = $request->user()->id;
        $payment->save();

        $shop->forceFill(['paid_until' => $data['paid_until']])->save();
        Log::info('Subscription updated', ['shop' => $shop->id, 'paid_until' => $data['paid_until'], 'by' => $request->user()->id]);

        return back()->with('status', __(':shop : payé jusqu’au :date.', ['shop' => $shop->name, 'date' => $shop->paid_until->translatedFormat('j M Y')]));
    }
}
