<?php

namespace App\Filament\Resources\SmsVendorAlerts;

use App\Filament\Resources\SmsVendorAlerts\Pages\ManageSmsVendorAlerts;
use App\Models\SmsVendorAlert;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Account-level SMS failures the schools reported (IP not whitelisted, wrong
 * API key, no balance...). They arrive only through the signed API; fix the
 * vendor account, then mark the alert resolved.
 */
class SmsVendorAlertResource extends Resource
{
    protected static ?string $model = SmsVendorAlert::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static string|UnitEnum|null $navigationGroup = 'Software';

    protected static ?string $navigationLabel = 'SMS Vendor Alerts';

    protected static ?string $modelLabel = 'SMS vendor alert';

    protected static ?int $navigationSort = 5;

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('school:id,name'))
            ->defaultSort('last_reported_at', 'desc')
            ->columns([
                TextColumn::make('school.name')
                    ->label('School')
                    ->searchable()
                    ->weight('bold')
                    ->wrap(),
                TextColumn::make('vendor_name')
                    ->label('Vendor')
                    ->searchable(),
                TextColumn::make('response_code')
                    ->label('Code')
                    ->badge()
                    ->color('danger')
                    ->placeholder('-'),
                TextColumn::make('message')
                    ->label('Reason')
                    ->wrap()
                    ->searchable(),
                TextColumn::make('report_count')
                    ->label('Reports')
                    ->alignEnd(),
                TextColumn::make('last_reported_at')
                    ->label('Last reported')
                    ->dateTime('d M Y, h:i A')
                    ->description(fn (SmsVendorAlert $record): string => 'First: '.$record->first_reported_at->format('d M Y, h:i A'))
                    ->sortable(),
                TextColumn::make('resolved_at')
                    ->label('Status')
                    ->badge()
                    ->state(fn (SmsVendorAlert $record): string => $record->isOpen() ? 'Open' : 'Resolved')
                    ->color(fn (SmsVendorAlert $record): string => $record->isOpen() ? 'danger' : 'success')
                    ->description(fn (SmsVendorAlert $record): ?string => $record->resolved_at?->format('d M Y, h:i A')),
            ])
            ->filters([
                TernaryFilter::make('open')
                    ->label('Status')
                    ->trueLabel('Open')
                    ->falseLabel('Resolved')
                    ->default(true)
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNull('resolved_at'),
                        false: fn (Builder $query): Builder => $query->whereNotNull('resolved_at'),
                    ),
                SelectFilter::make('school')
                    ->relationship('school', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                Action::make('resolve')
                    ->label('Resolve')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (SmsVendorAlert $record): bool => $record->isOpen())
                    ->requiresConfirmation()
                    ->modalDescription('সমস্যাটা ঠিক হয়েছে? আবার একই সমস্যা হলে স্কুল নতুন করে জানাবে।')
                    ->action(fn (SmsVendorAlert $record) => $record->update([
                        'resolved_at' => now(),
                        'resolved_by' => auth()->id(),
                    ]))
                    ->successNotificationTitle('Resolved'),
            ]);
    }

    public static function getNavigationBadge(): ?string
    {
        $open = SmsVendorAlert::query()->open()->count();

        return $open > 0 ? (string) $open : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Open SMS vendor alerts';
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSmsVendorAlerts::route('/'),
        ];
    }
}
