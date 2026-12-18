<?php

namespace App\Filament\Resources\SchoolInvoices\Tables;

use App\Enums\InvoiceStatus;
use App\Filament\Resources\SchoolInvoices\Actions\PrintInvoiceAction;
use App\Models\SchoolInvoice;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SchoolInvoicesTable
{
    /**
     * Also lists custom invoices: with $forSchools false the School column
     * reads Client, and the Month column and School filter are left out.
     */
    public static function configure(Table $table, bool $forSchools = true): Table
    {
        return $table
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('issue_date')->orderByDesc('id'))
            ->columns([
                TextColumn::make('display_number')
                    ->label('Invoice no.')
                    ->searchable(['invoice_number'])
                    ->sortable(['invoice_number'])
                    ->fontFamily('mono')
                    ->weight('bold')
                    ->color(fn (SchoolInvoice $record): ?string => $record->invoice_number === null ? 'gray' : null),

                TextColumn::make('bill_to_name')
                    ->label($forSchools ? 'School' : 'Client')
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('period_label')
                    ->label('Month')
                    ->placeholder('—')
                    ->sortable(['billing_year', 'billing_month'])
                    ->visible($forSchools),

                TextColumn::make('issue_date')
                    ->date('d M Y')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('due_date')
                    ->date('d M Y')
                    ->sortable()
                    ->color(fn (SchoolInvoice $record): ?string => $record->isOverdue() ? 'danger' : null)
                    ->description(fn (SchoolInvoice $record): ?string => $record->isOverdue() ? 'Overdue' : null),

                TextColumn::make('total')
                    ->formatStateUsing(fn (string $state): string => SchoolInvoice::money($state))
                    ->alignEnd()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('balance_due')
                    ->label('Due')
                    ->state(fn (SchoolInvoice $record): string => $record->isCancelled() ? '0' : $record->balanceDue())
                    ->formatStateUsing(fn (string $state): string => SchoolInvoice::money($state))
                    ->alignEnd()
                    ->color(fn (string $state): string => (float) $state > 0 ? 'danger' : 'gray'),

                TextColumn::make('status')
                    ->badge(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(InvoiceStatus::class)
                    ->multiple(),

                SelectFilter::make('school')
                    ->relationship('school', 'name')
                    ->searchable()
                    ->preload()
                    ->visible($forSchools),

                Filter::make('overdue')
                    ->label('Overdue only')
                    ->query(fn (Builder $query) => $query->overdue()),
            ])
            ->recordActions([
                PrintInvoiceAction::make()
                    ->iconButton()
                    ->tooltip('Print / Save as PDF'),

                ViewAction::make()
                    ->iconButton(),

                EditAction::make()
                    ->iconButton(),
            ]);
    }
}
