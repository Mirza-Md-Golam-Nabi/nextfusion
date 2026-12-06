<?php

namespace App\Http\Controllers;

use App\Models\SchoolInvoice;
use App\Services\Invoice\AmountInWords;
use App\Services\Invoice\InvoiceIssuer;
use Illuminate\Contracts\View\View;

/**
 * The A4 invoice page admins print or save as PDF. Registered as an
 * authenticated route of the admin panel, so only panel users reach it.
 */
class PrintSchoolInvoiceController extends Controller
{
    public function __invoke(SchoolInvoice $invoice): View
    {
        $invoice->load(['items', 'payments']);

        return view('invoices.school-invoice', [
            'invoice' => $invoice,
            'issuer' => InvoiceIssuer::fromSettings(),
            'amountInWords' => AmountInWords::taka($invoice->total),
        ]);
    }
}
