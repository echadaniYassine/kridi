<?php

namespace App\Http\Controllers;

use App\Enums\TransactionType;
use App\Models\Customer;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

class StatementController extends Controller
{
    /** Printable page (the browser's Print / Save as PDF also works from here). */
    public function show(Customer $customer): View
    {
        Gate::authorize('view', $customer);

        return view('statements.show', $this->data($customer));
    }

    /** Real PDF file, generated with mPDF (handles Arabic letters and right-to-left). */
    public function pdf(Customer $customer): Response
    {
        Gate::authorize('view', $customer);

        $tempDir = storage_path('framework/cache/mpdf');
        File::ensureDirectoryExists($tempDir);

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_top' => 14,
            'margin_bottom' => 14,
            'tempDir' => $tempDir,
            'autoScriptToLang' => true, // detect Arabic text...
            'autoLangToFont' => true,   // ...and switch to a font that has Arabic letters
        ]);

        $mpdf->SetTitle(__('Relevé de compte').' · '.$customer->name);
        $mpdf->WriteHTML(view('statements.pdf', $this->data($customer))->render());

        $name = Str::slug($customer->name) ?: 'client-'.$customer->id;

        return response($mpdf->Output('', Destination::STRING_RETURN), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="releve-'.$name.'-'.now()->format('Y-m-d').'.pdf"',
        ]);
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
            'shop' => $customer->user,
            'rows' => $rows,
            'totals' => $customer->totals(),
            'isRtl' => app()->getLocale() === 'ar',
        ];
    }
}
