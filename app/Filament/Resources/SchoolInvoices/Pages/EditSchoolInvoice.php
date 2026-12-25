<?php

namespace App\Filament\Resources\SchoolInvoices\Pages;

use App\Filament\Resources\SchoolInvoices\Actions\PrintInvoiceAction;
use App\Filament\Resources\SchoolInvoices\SchoolInvoiceResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Only drafts reach this page — the resource denies editing issued invoices.
 */
class EditSchoolInvoice extends EditRecord
{
    protected static string $resource = SchoolInvoiceResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Edit '.$this->getRecord()->display_number;
    }

    /**
     * Saving a draft brings its signature up to date, e.g. with an image that
     * was uploaded after the draft was made.
     */
    protected function beforeSave(): void
    {
        if ($this->getRecord()->invoice_signature_id !== null) {
            $this->getRecord()->copySignature();
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }

    protected function getHeaderActions(): array
    {
        return [
            PrintInvoiceAction::make(),
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
