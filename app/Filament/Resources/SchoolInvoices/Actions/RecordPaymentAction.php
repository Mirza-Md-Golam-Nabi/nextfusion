<?php

namespace App\Filament\Resources\SchoolInvoices\Actions;

use App\Enums\PaymentMethod;
use App\Models\SchoolInvoice;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Support\Icons\Heroicon;
use Livewire\Component;

class RecordPaymentAction
{
    /**
     * Fired after a payment is added or removed, so the payments table and the
     * invoice summary on the same page both show the new numbers.
     */
    public const PAYMENTS_CHANGED_EVENT = 'invoice-payments-changed';

    /**
     * Records money received against an issued invoice. Partial payments are
     * fine; more than the balance due is not.
     */
    public static function make(): Action
    {
        return Action::make('recordPayment')
            ->label('Record payment')
            ->icon(Heroicon::OutlinedBanknotes)
            ->color('success')
            ->visible(fn (SchoolInvoice $record): bool => $record->acceptsPayments())
            ->modalHeading('Record payment')
            ->modalDescription(fn (SchoolInvoice $record): string => "{$record->display_number} · Balance due: ".SchoolInvoice::money($record->balanceDue()))
            ->fillForm(fn (SchoolInvoice $record): array => [
                'paid_on' => today()->toDateString(),
                'amount' => $record->balanceDue(),
                'method' => PaymentMethod::Bkash->value,
            ])
            ->schema([
                Grid::make(['default' => 1, 'sm' => 2])
                    ->schema([
                        TextInput::make('amount')
                            ->label('Amount (৳)')
                            ->numeric()
                            ->required()
                            ->minValue(0.01)
                            ->maxValue(fn (SchoolInvoice $record): float => (float) $record->balanceDue()),
                        DatePicker::make('paid_on')
                            ->label('Paid on')
                            ->required()
                            ->maxDate(today())
                            ->native(false)
                            ->displayFormat('d M Y'),
                        Select::make('method')
                            ->options(PaymentMethod::class)
                            ->required(),
                        TextInput::make('reference')
                            ->label('Reference / TrxID')
                            ->maxLength(100),
                        TextInput::make('note')
                            ->maxLength(255)
                            ->columnSpanFull(),
                    ]),
            ])
            ->action(function (SchoolInvoice $record, array $data, Component $livewire): void {
                $record->payments()->create([...$data, 'received_by' => auth()->id()]);
                $record->refresh();

                $livewire->dispatch(self::PAYMENTS_CHANGED_EVENT);

                Notification::make()
                    ->title(SchoolInvoice::money($data['amount']).' received — '.$record->status->getLabel())
                    ->success()
                    ->send();
            });
    }
}
