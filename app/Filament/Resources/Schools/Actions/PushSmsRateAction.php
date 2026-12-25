<?php

namespace App\Filament\Resources\Schools\Actions;

use App\Models\School;
use App\Services\School\PushSchoolSmsRateService;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

class PushSmsRateAction
{
    /**
     * Sends a school its per-SMS charge again — the rate is pushed on every
     * save that changes it, this is for retrying when the school was down.
     */
    public static function make(): Action
    {
        return PushToSchoolAction::make('pushSmsRate', 'Send SMS Rate', Heroicon::OutlinedChatBubbleLeftEllipsis, self::push(...))
            ->visible(fn (School $record): bool => self::canPush($record));
    }

    public static function canPush(School $school): bool
    {
        return $school->hasBaseUrl() && $school->sms_rate_per_sms !== null;
    }

    /**
     * Pushes the rate and tells the admin how it went.
     */
    public static function push(School $school): void
    {
        PushToSchoolAction::push(
            $school,
            'SMS চার্জ',
            PushSchoolSmsRateService::class,
            describeSuccess: fn (float $appliedRate): string => "প্রতি SMS ৳{$appliedRate} সেট হয়েছে",
            retryHint: ' পরে "Send SMS Rate" দিয়ে আবার পাঠান।',
        );
    }
}
