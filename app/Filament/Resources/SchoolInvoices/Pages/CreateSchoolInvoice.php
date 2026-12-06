<?php

namespace App\Filament\Resources\SchoolInvoices\Pages;

use App\Filament\Resources\SchoolInvoices\SchoolInvoiceResource;
use App\Models\Setting;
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
            'vat_percent' => (float) (Setting::get('invoice_vat_percent') ?: 0),
            'notes' => Setting::get('invoice_default_notes'),
        ]);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
