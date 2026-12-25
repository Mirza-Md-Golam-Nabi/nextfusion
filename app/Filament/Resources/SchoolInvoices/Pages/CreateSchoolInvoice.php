<?php

namespace App\Filament\Resources\SchoolInvoices\Pages;

use App\Filament\Resources\SchoolInvoices\SchoolInvoiceResource;
use App\Services\Invoice\CreateMonthlyInvoiceService;
use Filament\Resources\Pages\CreateRecord;

/**
 * Every new invoice starts as a draft: it is checked on its page, then issued.
 */
class CreateSchoolInvoice extends CreateRecord
{
    protected static string $resource = SchoolInvoiceResource::class;

    protected static ?string $title = 'New invoice';

    protected function fillForm(): void
    {
        parent::fillForm();

        $this->form->fill([
            ...$this->form->getRawState(),
            ...CreateMonthlyInvoiceService::defaultTerms(),
        ]);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
