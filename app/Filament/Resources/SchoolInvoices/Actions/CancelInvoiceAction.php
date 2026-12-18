<?php

namespace App\Filament\Resources\SchoolInvoices\Actions;

use App\Models\SchoolInvoice;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use LogicException;

class CancelInvoiceAction
{
    /**
     * Voids an issued invoice. It stays on record with its number, stamped
     * CANCELLED, so the number series has no gaps.
     */
    public static function make(): Action
    {
        return Action::make('cancel')
            ->label('Cancel invoice')
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->visible(fn (SchoolInvoice $record): bool => ! $record->isDraft() && ! $record->isCancelled() && ! $record->payments()->exists())
            ->requiresConfirmation()
            ->modalHeading('Cancel this invoice?')
            ->modalDescription(fn (SchoolInvoice $record): string => $record->isCustom()
                ? 'ইনভয়েসটা মুছবে না — "CANCELLED" ছাপসহ রেকর্ডে থাকবে। দরকার হলে নতুন ইনভয়েস বানান।'
                : 'ইনভয়েসটা মুছবে না — "CANCELLED" ছাপসহ রেকর্ডে থাকবে, আর এই মাসের জন্য নতুন ইনভয়েস বানানো যাবে।')
            ->schema([
                TextInput::make('reason')
                    ->label('Reason')
                    ->required()
                    ->maxLength(255),
            ])
            ->modalSubmitActionLabel('Cancel invoice')
            ->action(function (SchoolInvoice $record, array $data): void {
                try {
                    $record->cancel($data['reason']);
                } catch (LogicException $exception) {
                    Notification::make()->title($exception->getMessage())->danger()->send();

                    return;
                }

                Notification::make()
                    ->title("Invoice {$record->display_number} cancelled")
                    ->success()
                    ->send();
            });
    }
}
