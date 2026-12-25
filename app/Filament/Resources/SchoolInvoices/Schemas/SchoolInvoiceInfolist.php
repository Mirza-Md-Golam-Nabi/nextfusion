<?php

namespace App\Filament\Resources\SchoolInvoices\Schemas;

use App\Models\SchoolInvoice;
use App\Models\SchoolInvoiceItem;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;

class SchoolInvoiceInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Cancelled')
                    ->description(fn (SchoolInvoice $record): string => 'Cancelled on '.$record->cancelled_at?->format('d M Y, h:i A').' — '.$record->cancellation_reason)
                    ->icon('heroicon-o-no-symbol')
                    ->iconColor('danger')
                    ->columnSpanFull()
                    ->visible(fn (SchoolInvoice $record): bool => $record->isCancelled()),

                Section::make()
                    ->columnSpanFull()
                    ->columns(['default' => 2, 'md' => 3, 'xl' => 6])
                    ->schema([
                        TextEntry::make('display_number')
                            ->label('Invoice no.')
                            ->weight(FontWeight::Bold)
                            ->fontFamily('mono')
                            ->copyable(fn (SchoolInvoice $record): bool => $record->invoice_number !== null),
                        TextEntry::make('status')
                            ->badge(),
                        TextEntry::make('period_label')
                            ->label(fn (SchoolInvoice $record): string => $record->isCustom() ? 'Billing period' : 'Billing month')
                            ->placeholder('—'),
                        TextEntry::make('issue_date')
                            ->label('Issue date')
                            ->date('d M Y'),
                        TextEntry::make('due_date')
                            ->label('Due date')
                            ->date('d M Y')
                            ->color(fn (SchoolInvoice $record): ?string => $record->isOverdue() ? 'danger' : null)
                            ->belowContent(fn (SchoolInvoice $record): ?string => $record->isOverdue() ? 'Overdue by '.(int) $record->due_date->diffInDays(today()).' days' : null),
                        TextEntry::make('balance_due')
                            ->label('Balance due')
                            ->state(fn (SchoolInvoice $record): string => SchoolInvoice::money($record->isCancelled() ? 0 : $record->balanceDue()))
                            ->weight(FontWeight::Bold)
                            ->size(TextSize::Large)
                            ->color(fn (SchoolInvoice $record): string => (float) $record->balanceDue() > 0 && ! $record->isCancelled() ? 'danger' : 'success'),
                    ]),

                Section::make('Bill to')
                    ->columnSpanFull()
                    ->columns(['default' => 1, 'md' => 2, 'xl' => 4])
                    ->schema([
                        TextEntry::make('bill_to_name')
                            ->label(fn (SchoolInvoice $record): string => $record->isCustom() ? 'Client' : 'School')
                            ->weight(FontWeight::Bold),
                        TextEntry::make('bill_to_contact_person')
                            ->label('Attention')
                            ->placeholder('—'),
                        TextEntry::make('bill_to_phone')
                            ->label('Phone')
                            ->placeholder('—'),
                        TextEntry::make('bill_to_email')
                            ->label('Email')
                            ->placeholder('—'),
                        TextEntry::make('bill_to_address')
                            ->label('Address')
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ]),

                Section::make('Items')
                    ->columnSpanFull()
                    ->schema([
                        RepeatableEntry::make('items')
                            ->hiddenLabel()
                            ->table([
                                TableColumn::make('Description'),
                                TableColumn::make('Qty')->alignment(Alignment::End),
                                TableColumn::make('Unit price')->alignment(Alignment::End),
                                TableColumn::make('Amount')->alignment(Alignment::End),
                            ])
                            ->schema([
                                TextEntry::make('description')
                                    ->belowContent(fn (SchoolInvoiceItem $record): string => $record->type->getLabel()),
                                TextEntry::make('quantity_label')
                                    ->state(fn (SchoolInvoiceItem $record): string => trim($record->quantity_label.' '.$record->unit))
                                    ->alignEnd(),
                                TextEntry::make('unit_price')
                                    ->formatStateUsing(fn (string $state): string => SchoolInvoice::money($state))
                                    ->alignEnd(),
                                TextEntry::make('amount')
                                    ->formatStateUsing(fn (string $state): string => SchoolInvoice::money($state))
                                    ->weight(FontWeight::Bold)
                                    ->alignEnd(),
                            ]),
                    ]),

                Grid::make(['default' => 1, 'lg' => 2])
                    ->columnSpanFull()
                    ->schema([
                        Section::make('Notes')
                            ->schema([
                                TextEntry::make('notes')
                                    ->hiddenLabel()
                                    ->placeholder('No notes')
                                    ->prose(),
                            ]),

                        Section::make('Summary')
                            ->columns(2)
                            ->schema([
                                self::amountEntry('subtotal', 'Subtotal'),
                                self::amountEntry('vat_amount', 'VAT')
                                    ->label(fn (SchoolInvoice $record): string => $record->vat_label),
                                self::amountEntry('subtotal_with_vat', 'Subtotal + VAT')
                                    ->state(fn (SchoolInvoice $record): string => $record->subtotalWithVat()),
                                self::amountEntry('discount_amount', 'Discount'),
                                self::amountEntry('total', 'Total payable')
                                    ->size(TextSize::Large)
                                    ->color('primary'),
                                self::amountEntry('amount_paid', 'Paid')
                                    ->color('success'),
                                TextEntry::make('issued_at')
                                    ->label('Issued at')
                                    ->dateTime('d M Y, h:i A')
                                    ->placeholder('Not issued yet'),
                                TextEntry::make('signatory_name')
                                    ->label('Authorized signature')
                                    ->belowContent(fn (SchoolInvoice $record): ?string => $record->signatory_designation)
                                    ->placeholder('Sign by hand'),
                            ]),
                    ]),
            ]);
    }

    private static function amountEntry(string $name, string $label): TextEntry
    {
        return TextEntry::make($name)
            ->label($label)
            ->formatStateUsing(fn (string $state): string => SchoolInvoice::money($state))
            ->weight(FontWeight::Bold);
    }
}
