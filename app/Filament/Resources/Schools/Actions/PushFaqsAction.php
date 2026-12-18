<?php

namespace App\Filament\Resources\Schools\Actions;

use App\Models\School;
use App\Services\School\PushSchoolFaqsService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Throwable;

class PushFaqsAction
{
    /**
     * Sends one school the full FAQ list - e.g. a newly added school, or one
     * that was down when the FAQ was last sent.
     */
    public static function make(): Action
    {
        return Action::make('pushFaqs')
            ->label('Send FAQ')
            ->icon(Heroicon::OutlinedQuestionMarkCircle)
            ->color('gray')
            ->visible(fn (School $record): bool => filled($record->base_url))
            ->action(fn (School $record) => self::push($record));
    }

    /**
     * Pushes the FAQ and tells the admin how it went.
     */
    public static function push(School $school): void
    {
        try {
            $synced = app(PushSchoolFaqsService::class)->handle($school);
        } catch (Throwable $exception) {
            report($exception);

            Notification::make()
                ->title("{$school->name}-এ FAQ পাঠানো যায়নি")
                ->body(PushSchoolFaqsService::describeFailure($exception))
                ->danger()
                ->persistent()
                ->send();

            return;
        }

        Notification::make()
            ->title("{$school->name}: {$synced} টি FAQ সেট হয়েছে")
            ->success()
            ->send();
    }
}
