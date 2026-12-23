<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Reminder;
use App\Support\ReminderQueue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReminderController extends Controller
{
    /** Reminder center: who to remind today, who is due soon, who was just reminded. */
    public function index(): View
    {
        return view('reminders.index', [
            ...ReminderQueue::build(),
            'history' => Reminder::query()->with(['customer', 'user'])->latest('created_at')->latest('id')->limit(20)->get(),
            'locale' => app()->getLocale() === 'ar' ? 'ar' : 'fr',
        ]);
    }

    /**
     * Log the reminder, then open WhatsApp with the message ready.
     * The person still presses Send in WhatsApp: Kridi never sends on its own.
     */
    public function store(Request $request, Customer $customer): RedirectResponse
    {
        Gate::authorize('view', $customer);

        $locale = $request->validate(['locale' => ['required', Rule::in(['fr', 'ar'])]])['locale'];
        $balance = $customer->balance();
        $url = $customer->reminderUrl($locale, $balance);

        if (! $url) {
            return back()->with('status', __('Pas de rappel possible : pas de téléphone ou rien à payer.'));
        }

        $customer->reminders()->create([
            'user_id' => $request->user()->id,
            'channel' => 'whatsapp',
            'locale' => $locale,
            'balance' => $balance,
        ]);
        ReminderQueue::forget($request->user()->shop_id);

        return redirect()->away($url);
    }
}
