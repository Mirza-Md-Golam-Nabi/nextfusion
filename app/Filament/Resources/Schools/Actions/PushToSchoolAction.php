<?php

namespace App\Filament\Resources\Schools\Actions;

use App\Models\School;
use Closure;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Throwable;

/**
 * The shared part of every "send this to one school" button on a school's
 * page. PushToAllSchoolsAction is its counterpart for every school at once.
 */
class PushToSchoolAction
{
    /**
     * @param  Closure(School): void  $push
     */
    public static function make(string $name, string $label, Heroicon $icon, Closure $push): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon($icon)
            ->color('gray')
            ->visible(fn (School $record): bool => $record->hasBaseUrl())
            ->action(fn (School $record) => $push($record));
    }

    /**
     * Sends to the school and tells the admin how it went.
     *
     * @param  string  $what  What is being sent, e.g. "FAQ" - used in the messages.
     * @param  class-string  $service  A PushSchool...Service with handle() and describeFailure().
     * @param  (Closure(mixed): string)|null  $describeSuccess  Turns the service's result into a message; by default it is a count.
     * @param  string  $retryHint  Added after the reason when it fails.
     */
    public static function push(School $school, string $what, string $service, ?Closure $describeSuccess = null, string $retryHint = ''): void
    {
        try {
            $result = app($service)->handle($school);
        } catch (Throwable $exception) {
            report($exception);

            Notification::make()
                ->title("{$school->name}-এ {$what} পাঠানো যায়নি")
                ->body($service::describeFailure($exception).$retryHint)
                ->danger()
                ->persistent()
                ->send();

            return;
        }

        Notification::make()
            ->title("{$school->name}: ".($describeSuccess ? $describeSuccess($result) : "{$result} টি {$what} সেট হয়েছে"))
            ->success()
            ->send();
    }
}
