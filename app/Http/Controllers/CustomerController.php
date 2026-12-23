<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomerRequest;
use App\Models\Customer;
use App\Support\CreditStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $digits = preg_replace('/\D+/', '', $search);
        $sort = in_array($request->query('sort'), ['name', 'recent'], true) ? $request->query('sort') : 'debt';

        $status = in_array($request->query('status'), CreditStatus::FILTERS, true) ? $request->query('status') : null;

        $query = Customer::query()
            ->withBalance()
            ->withMax('transactions as last_at', 'occurred_at')
            ->with('shop')
            ->when($search !== '', function ($query) use ($search, $digits) {
                $query->where(function ($where) use ($search, $digits) {
                    $where->where('name', 'like', '%'.$search.'%');

                    if ($digits !== '') {
                        // "0612" also finds 212612...
                        $where->orWhere('phone', 'like', '%'.ltrim($digits, '0').'%');
                    }
                });
            })
            ->when($sort === 'debt', fn ($q) => $q->orderByDesc('balance'))
            ->when($sort === 'recent', fn ($q) => $q->latest())
            ->orderBy('name');

        if ($status) {
            // the status is computed, not stored: filter in PHP, then page by hand
            $matching = CreditStatus::apply($query->get())
                ->filter(fn (Customer $c) => CreditStatus::matches($c, $status))
                ->values();
            $page = LengthAwarePaginator::resolveCurrentPage();
            $customers = new LengthAwarePaginator($matching->forPage($page, 30)->values(), $matching->count(), 30, $page, [
                'path' => $request->url(),
                'query' => $request->query(),
            ]);
        } else {
            $customers = $query->paginate(30)->withQueryString();
            CreditStatus::apply($customers->getCollection());
        }

        // how many customers in each status, for the filter chips
        $counts = CreditStatus::counts(CreditStatus::apply(Customer::query()->withBalance()->with('shop')->get()));

        return view('customers.index', compact('customers', 'search', 'sort', 'status', 'counts'));
    }

    public function create(): View
    {
        return view('customers.create', ['customer' => new Customer]);
    }

    public function store(CustomerRequest $request): RedirectResponse
    {
        if (! $request->user()->shop->isActive()) {
            return back()->withInput()->withErrors(['first_name' => __('Abonnement terminé : renouvelez pour ajouter des clients.')]);
        }

        $data = $request->payload();
        $customer = new Customer($data);
        $customer->whatsapp_consent_at = $data['whatsapp_consent_at'];
        $customer->save();

        return redirect()->route('customers.show', $customer)->with('status', __('Client ajouté.'));
    }

    public function show(Customer $customer): View
    {
        Gate::authorize('view', $customer);

        $totals = $customer->totals();
        $customer->balance = $totals['balance'];
        CreditStatus::forOne($customer);
        $locale = app()->getLocale() === 'ar' ? 'ar' : 'fr';
        $otherLocale = $locale === 'ar' ? 'fr' : 'ar';

        return view('customers.show', [
            'customer' => $customer,
            'totals' => $totals,
            'transactions' => tap($customer->transactions()->with('creator')->latest('occurred_at')->latest('id')->paginate(20))
                ->each(fn ($t) => $t->setRelation('customer', $customer)), // blocked status already worked out
            'reminders' => [
                'main' => $customer->reminderUrl($locale, $totals['balance']),
                'other' => $customer->reminderUrl($otherLocale, $totals['balance']),
                'locale' => $locale,
                'otherLocale' => $otherLocale,
            ],
            'receipts' => $customer->receipts()->get(),
            'lastReminder' => $customer->reminders()->with('user')->latest('created_at')->latest('id')->first(),
        ]);
    }

    public function edit(Customer $customer): View
    {
        Gate::authorize('update', $customer);

        return view('customers.edit', compact('customer'));
    }

    public function update(CustomerRequest $request, Customer $customer): RedirectResponse
    {
        Gate::authorize('update', $customer);

        $data = $request->payload($customer);
        $customer->whatsapp_consent_at = $data['whatsapp_consent_at'];
        $customer->update($data);

        return redirect()->route('customers.show', $customer)->with('status', __('Client modifié.'));
    }

    /** The owner lets a blocked client take credit again, until the end of this month. Logged. */
    public function unlock(Request $request, Customer $customer): RedirectResponse
    {
        Gate::authorize('view', $customer);
        abort_unless($request->user()->isOwner(), 403);

        $customer->forceFill(['credit_unlocked_until' => today()->endOfMonth()->toDateString()])->saveQuietly();
        $customer->logActivity('unlocked');

        return back()->with('status', __('Crédit débloqué jusqu’à la fin du mois.'));
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        Gate::authorize('delete', $customer);

        $customer->delete(); // soft delete: the row stays in the database

        return redirect()->route('customers.index')->with('status', __('Client supprimé.'));
    }
}
