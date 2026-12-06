<?php

namespace App\Filament\Resources\SchoolInvoices\Actions;

use App\Models\SchoolInvoice;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use LogicException;

class IssueInvoiceAction
{
    /**
     * Turns a draft into an official, numbered invoice. After this it can no
     * longer be edited.
     */
    public static function make(): Action
    {
        return Action::make('issue')
            ->label('Issue invoice')
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->color('primary')
            ->visible(fn (SchoolInvoice $record): bool => $record->isDraft())
            ->requiresConfirmation()
            ->modalHeading('Issue this invoice?')
            ->modalDescription(fn (SchoolInvoice $record): string => 'ইনভয়েসটা একটা নম্বর পাবে আর মোট '.SchoolInvoice::money($record->total).' চূড়ান্ত হয়ে যাবে। Issue করার পর আর edit করা যাবে না — ভুল হলে Cancel করে নতুন বানাতে হবে।')
            ->modalSubmitActionLabel('Issue')
            ->action(function (SchoolInvoice $record): void {
                try {
                    $record->issue();
                } catch (LogicException $exception) {
                    Notification::make()->title($exception->getMessage())->danger()->send();

                    return;
                }

                Notification::make()
                    ->title("Invoice {$record->invoice_number} issued")
                    ->success()
                    ->send();
            });
    }
}
