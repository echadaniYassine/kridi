<?php

namespace App\Http\Controllers;

use App\Enums\TransactionType;
use App\Models\Customer;
use App\Support\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StatementController extends Controller
{
    /** Printable page (the browser's Print / Save as PDF also works from here). */
    public function show(Customer $customer): View
    {
        Gate::authorize('view', $customer);

        return view('statements.show', [
            ...$this->data($customer),
            'backUrl' => route('customers.show', $customer),
            'pdfUrl' => route('customers.statement.pdf', $customer),
        ]);
    }

    /** The same statement, opened by the customer from the private link (no login). */
    public function publicShow(string $token): View|Response
    {
        $customer = $this->byToken($token);

        if (! $customer->shareIsActive()) {
            return response()->view('statements.expired', ['shop' => $customer->shop], 410);
        }

        return view('statements.show', [
            ...$this->data($customer),
            'backUrl' => null,
            'pdfUrl' => route('statement.public.pdf', $token),
        ]);
    }

    public function publicPdf(Request $request, string $token): Response
    {
        $customer = $this->byToken($token);
        abort_unless($customer->shareIsActive(), 410);

        return $this->renderPdf($request, $customer);
    }

    /** Create a private link (or a new one, which kills the old one). */
    public function share(Customer $customer): RedirectResponse
    {
        Gate::authorize('view', $customer);

        $customer->forceFill([
            'share_token' => Str::random(40),
            'share_token_created_at' => now(),
        ])->saveQuietly();

        return back()->with('status', __('Lien du relevé prêt. Envoyez-le au client.'));
    }

    public function unshare(Customer $customer): RedirectResponse
    {
        Gate::authorize('view', $customer);

        $customer->forceFill(['share_token' => null, 'share_token_created_at' => null])->saveQuietly();

        return back()->with('status', __('Lien désactivé. L’ancien lien ne marche plus.'));
    }

    private function byToken(string $token): Customer
    {
        abort_unless(strlen($token) === 40, 404);

        // no one is logged in here, so the shop scope does nothing: the token alone finds the customer
        return Customer::query()->with('shop')->where('share_token', $token)->firstOrFail();
    }

    /** Real PDF file (mPDF), in the app's language or the one asked with ?lang=fr|ar. */
    public function pdf(Request $request, Customer $customer): Response
    {
        Gate::authorize('view', $customer);

        return $this->renderPdf($request, $customer);
    }

    private function renderPdf(Request $request, Customer $customer): Response
    {
        $name = Str::slug($customer->name) ?: 'client-'.$customer->id;

        return Pdf::response(Pdf::locale($request), fn () => [
            'view' => 'statements.pdf',
            'data' => $this->data($customer),
            'title' => __('Relevé de compte').' · '.$customer->name,
        ], 'releve-'.$name.'-'.now()->format('Y-m-d').'.pdf');
    }

    /**
     * Every operation from oldest to newest, with the running balance after each one.
     * The running total is kept in centimes (integers) so it never drifts.
     *
     * @return array<string, mixed>
     */
    private function data(Customer $customer): array
    {
        $cents = 0;

        $rows = $customer->transactions()
            ->oldest('occurred_at')
            ->oldest('id')
            ->get()
            ->map(function ($transaction) use (&$cents) {
                $amount = (int) round((float) $transaction->amount * 100);
                $cents += $transaction->type === TransactionType::Credit ? $amount : -$amount;

                return [
                    'transaction' => $transaction,
                    'running' => $cents / 100,
                ];
            });

        return [
            'customer' => $customer,
            'shop' => $customer->shop,
            'rows' => $rows,
            'totals' => $customer->totals(),
            'isRtl' => app()->getLocale() === 'ar',
        ];
    }
}
