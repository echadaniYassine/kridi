<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Receipt;
use App\Support\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class ReceiptController extends Controller
{
    /** The receipt of one paid month, as a PDF, in the app's language or ?lang=fr|ar. */
    public function pdf(Request $request, Customer $customer, Receipt $receipt): Response
    {
        Gate::authorize('view', $customer);
        abort_unless($receipt->customer_id === $customer->id, 404);

        return Pdf::response(Pdf::locale($request), fn () => [
            'view' => 'receipts.pdf',
            'data' => ['receipt' => $receipt, 'customer' => $customer, 'shop' => $customer->shop],
            'title' => __('Reçu').' · '.$receipt->month->translatedFormat('F Y').' · '.$customer->name,
        ], $receipt->fileName());
    }
}
