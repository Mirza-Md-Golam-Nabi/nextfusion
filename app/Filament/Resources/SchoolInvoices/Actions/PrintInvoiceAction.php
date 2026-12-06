<?php

namespace App\Filament\Resources\SchoolInvoices\Actions;

use App\Models\SchoolInvoice;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Support\Icons\Heroicon;

class PrintInvoiceAction
{
    /**
     * Opens the A4 invoice in a new tab, ready to print or save as PDF.
     */
    public static function make(): Action
    {
        return Action::make('print')
            ->label('Print / PDF')
            ->icon(Heroicon::OutlinedPrinter)
            ->color('gray')
            ->url(fn (SchoolInvoice $record): string => self::url($record), shouldOpenInNewTab: true);
    }

    public static function url(SchoolInvoice $invoice): string
    {
        return Filament::getPanel('admin')->route('school-invoices.print', ['invoice' => $invoice]);
    }
}
