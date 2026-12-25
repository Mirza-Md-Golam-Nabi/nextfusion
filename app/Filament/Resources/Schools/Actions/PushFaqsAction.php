<?php

namespace App\Filament\Resources\Schools\Actions;

use App\Models\School;
use App\Services\School\PushSchoolFaqsService;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

class PushFaqsAction
{
    /**
     * Sends one school the full FAQ list - e.g. a newly added school, or one
     * that was down when the FAQ was last sent.
     */
    public static function make(): Action
    {
        return PushToSchoolAction::make('pushFaqs', 'Send FAQ', Heroicon::OutlinedQuestionMarkCircle,
            fn (School $school) => PushToSchoolAction::push($school, 'FAQ', PushSchoolFaqsService::class),
        );
    }
}
