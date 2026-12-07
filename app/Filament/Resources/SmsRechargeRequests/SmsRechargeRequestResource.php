<?php

namespace App\Filament\Resources\SmsRechargeRequests;

use App\Enums\SmsRechargeRequestStatus;
use App\Filament\Resources\SmsRechargeRequests\Actions\CreditSmsBalanceAction;
use App\Filament\Resources\SmsRechargeRequests\Pages\ManageSmsRechargeRequests;
use App\Models\SmsRechargeRequest;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * SMS recharge requests the schools' admins sent. They arrive only through
 * the signed API; once the payment is confirmed, "Credit" adds the balance
 * on the school's server.
 */
class SmsRechargeRequestResource extends Resource
{
    protected static ?string $model = SmsRechargeRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Software';

    protected static ?string $navigationLabel = 'SMS Recharge Requests';

    protected static ?string $modelLabel = 'SMS recharge request';

    protected static ?int $navigationSort = 4;

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('school:id,name'))
            ->defaultSort('requested_at', 'desc')
            ->columns([
                TextColumn::make('school.name')
                    ->label('School')
                    ->searchable()
                    ->weight('bold')
                    ->wrap(),
                TextColumn::make('amount')
                    ->label('Amount')
                    ->money('BDT')
                    ->description(fn (SmsRechargeRequest $record): ?string => $record->estimated_sms !== null
                        ? '~'.number_format($record->estimated_sms).' SMS'
                        : null)
                    ->sortable()
                    ->alignEnd(),
                TextColumn::make('requested_by.name')
                    ->label('Requested by')
                    ->description(fn (SmsRechargeRequest $record): ?string => $record->requested_by['phone'] ?? null)
                    ->placeholder('-'),
                TextColumn::make('note')
                    ->limit(40)
                    ->tooltip(fn (SmsRechargeRequest $record): ?string => $record->note)
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('requested_at')
                    ->label('Requested')
                    ->dateTime('d M Y, h:i A')
                    ->sortable(),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('credited_amount')
                    ->label('Credited')
                    ->money('BDT')
                    ->description(fn (SmsRechargeRequest $record): ?string => $record->credited_at?->format('d M Y, h:i A'))
                    ->placeholder('-')
                    ->alignEnd(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(SmsRechargeRequestStatus::class),
                SelectFilter::make('school')
                    ->relationship('school', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                CreditSmsBalanceAction::make(),
            ]);
    }

    public static function getNavigationBadge(): ?string
    {
        $pending = SmsRechargeRequest::query()->where('status', SmsRechargeRequestStatus::Pending)->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Pending recharge requests';
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSmsRechargeRequests::route('/'),
        ];
    }
}
