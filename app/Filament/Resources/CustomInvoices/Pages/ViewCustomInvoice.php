<?php

namespace App\Filament\Resources\CustomInvoices\Pages;

use App\Filament\Resources\CustomInvoices\CustomInvoiceResource;
use App\Filament\Resources\SchoolInvoices\Pages\ViewSchoolInvoice;

/**
 * The same page as a school invoice's: print, issue, record payment, cancel.
 */
class ViewCustomInvoice extends ViewSchoolInvoice
{
    protected static string $resource = CustomInvoiceResource::class;
}
