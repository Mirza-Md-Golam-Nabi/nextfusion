<?php

namespace App\Filament\Resources\CustomInvoices\Pages;

use App\Filament\Resources\CustomInvoices\CustomInvoiceResource;
use App\Filament\Resources\SchoolInvoices\Pages\CreateSchoolInvoice;

/**
 * Starts a draft with no school, with the same default VAT and notes as a
 * school invoice.
 */
class CreateCustomInvoice extends CreateSchoolInvoice
{
    protected static string $resource = CustomInvoiceResource::class;

    protected static ?string $title = 'New custom invoice';
}
