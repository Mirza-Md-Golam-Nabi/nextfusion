<?php

namespace App\Filament\Resources\SchoolInvoices\Pages;

use App\Filament\Resources\SchoolInvoices\Actions\CancelInvoiceAction;
use App\Filament\Resources\SchoolInvoices\Actions\IssueInvoiceAction;
use App\Filament\Resources\SchoolInvoices\Actions\PrintInvoiceAction;
use App\Filament\Resources\SchoolInvoices\Actions\RecordPaymentAction;
use App\Filament\Resources\SchoolInvoices\SchoolInvoiceResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\On;

class ViewSchoolInvoice extends ViewRecord
{
    protected static string $resource = SchoolInvoiceResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Invoice '.$this->getRecord()->display_number;
    }

    /**
     * A payment was added or removed — reload the totals and status shown above.
     */
    #[On(RecordPaymentAction::PAYMENTS_CHANGED_EVENT)]
    public function refreshInvoice(): void
    {
        $this->getRecord()->refresh();
    }

    protected function getHeaderActions(): array
    {
        return [
            PrintInvoiceAction::make(),
            IssueInvoiceAction::make(),
            RecordPaymentAction::make(),
            EditAction::make(),
            CancelInvoiceAction::make(),
            DeleteAction::make(),
        ];
    }
}
