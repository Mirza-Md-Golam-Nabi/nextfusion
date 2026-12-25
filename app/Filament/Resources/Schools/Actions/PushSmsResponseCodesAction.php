<?php

namespace App\Filament\Resources\Schools\Actions;

use App\Models\School;
use App\Services\School\PushSchoolSmsResponseCodesService;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

class PushSmsResponseCodesAction
{
    /**
     * Sends one school the full SMS response code list — e.g. a newly added
     * school, or one that was down when the codes were last sent.
     */
    public static function make(): Action
    {
        return PushToSchoolAction::make('pushSmsResponseCodes', 'Send Response Codes', Heroicon::OutlinedCodeBracketSquare,
            fn (School $school) => PushToSchoolAction::push($school, 'Response Code', PushSchoolSmsResponseCodesService::class),
        );
    }
}
