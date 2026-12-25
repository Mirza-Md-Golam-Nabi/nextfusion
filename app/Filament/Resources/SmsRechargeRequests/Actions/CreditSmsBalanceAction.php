<?php

namespace App\Filament\Resources\SmsRechargeRequests\Actions;

use App\Models\SmsRechargeRequest;
use App\Services\School\PushSchoolSmsCreditService;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Throwable;

class CreditSmsBalanceAction
{
    /**
     * Adds the paid amount to the school's SMS balance on its own server. The
     * amount defaults to what the school asked for, and can be changed when a
     * different amount was paid.
     */
    public static function make(): Action
    {
        return Action::make('creditSmsBalance')
            ->label('Credit')
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('success')
            ->visible(fn (SmsRechargeRequest $record): bool => $record->isPending())
            ->modalHeading('Credit SMS balance')
            ->modalDescription(fn (SmsRechargeRequest $record): string => "{$record->school->name} - পেমেন্ট নিশ্চিত হলে তবেই credit করুন। টাকা সাথে সাথে স্কুলের SMS balance-এ যোগ হবে।")
            ->modalSubmitActionLabel('Credit')
            ->modalWidth('md')
            ->fillForm(fn (SmsRechargeRequest $record): array => ['amount' => (float) $record->amount])
            ->schema([
                TextInput::make('amount')
                    ->label('Amount (৳)')
                    ->numeric()
                    ->required()
                    ->minValue(1)
                    ->maxValue(SmsRechargeRequest::MAX_AMOUNT),
            ])
            ->action(fn (SmsRechargeRequest $record, array $data) => self::credit($record, (float) $data['amount']));
    }

    /**
     * Credits the school and tells the admin how it went.
     */
    public static function credit(SmsRechargeRequest $rechargeRequest, float $amount): void
    {
        $schoolName = $rechargeRequest->school->name;

        try {
            $balance = app(PushSchoolSmsCreditService::class)->handle($rechargeRequest, $amount, auth()->user());
        } catch (Throwable $exception) {
            report($exception);

            Notification::make()
                ->title("{$schoolName}-এ balance যোগ করা যায়নি")
                ->body(PushSchoolSmsCreditService::describeFailure($exception).' পরে "Credit" দিয়ে আবার চেষ্টা করুন - দুবার যোগ হবে না।')
                ->danger()
                ->persistent()
                ->send();

            return;
        }

        Notification::make()
            ->title("{$schoolName}: ৳{$amount} যোগ হয়েছে")
            ->body("স্কুলের বর্তমান SMS balance ৳{$balance}")
            ->success()
            ->send();
    }
}
