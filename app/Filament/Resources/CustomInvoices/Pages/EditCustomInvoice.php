<?php

namespace App\Filament\Resources\CustomInvoices\Pages;

use App\Filament\Resources\CustomInvoices\CustomInvoiceResource;
use App\Filament\Resources\SchoolInvoices\Pages\EditSchoolInvoice;

/**
 * Only drafts reach this page — issued invoices are frozen.
 */
class EditCustomInvoice extends EditSchoolInvoice
{
    protected static string $resource = CustomInvoiceResource::class;
}
