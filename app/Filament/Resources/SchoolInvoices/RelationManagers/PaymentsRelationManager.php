<?php

namespace App\Filament\Resources\SchoolInvoices\RelationManagers;

use App\Filament\Resources\SchoolInvoices\Actions\RecordPaymentAction;
use App\Models\SchoolInvoice;
use Filament\Actions\DeleteAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Livewire\Attributes\On;

/**
 * Payments are added from the "Record payment" button on the invoice page;
 * here they are listed, and a mistaken one can be removed.
 */
class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    protected static ?string $title = 'Payments';

    public function isReadOnly(): bool
    {
        return false;
    }

    #[On(RecordPaymentAction::PAYMENTS_CHANGED_EVENT)]
    public function refreshPayments(): void
    {
        // Re-rendering is enough: the table queries the payments afresh.
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('reference')
            ->defaultSort('paid_on', 'desc')
            ->emptyStateHeading('No payments yet')
            ->columns([
                TextColumn::make('paid_on')
                    ->label('Paid on')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('amount')
                    ->formatStateUsing(fn (string $state): string => SchoolInvoice::money($state))
                    ->alignEnd()
                    ->weight('bold'),

                TextColumn::make('method')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('reference')
                    ->label('Reference / TrxID')
                    ->fontFamily('mono')
                    ->copyable()
                    ->placeholder('—'),

                TextColumn::make('note')
                    ->placeholder('—')
                    ->wrap()
                    ->toggleable(),

                TextColumn::make('receiver.name')
                    ->label('Entered by')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                DeleteAction::make()
                    ->iconButton()
                    ->modalDescription('ভুল এন্ট্রি হলে মুছুন — ইনভয়েসের বকেয়া আবার হিসাব হবে।')
                    ->after(fn () => $this->dispatch(RecordPaymentAction::PAYMENTS_CHANGED_EVENT)),
            ]);
    }
}
