<?php

namespace App\Filament\Resources\Schools\Actions;

use App\Models\School;
use App\Services\School\PushSchoolSmsVendorsService;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

class PushSmsVendorsAction
{
    /**
     * Sends one school the SMS vendors (API key, Sender ID) — e.g. a newly
     * added school, or one that was down when the vendors were last sent.
     */
    public static function make(): Action
    {
        return PushToSchoolAction::make('pushSmsVendors', 'Send SMS Vendors', Heroicon::OutlinedServerStack,
            fn (School $school) => PushToSchoolAction::push($school, 'SMS Vendor', PushSchoolSmsVendorsService::class),
        );
    }
}
