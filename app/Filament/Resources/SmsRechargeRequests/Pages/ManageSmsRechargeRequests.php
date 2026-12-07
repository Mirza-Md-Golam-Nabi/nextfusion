<?php

namespace App\Filament\Resources\SmsRechargeRequests\Pages;

use App\Filament\Resources\SmsRechargeRequests\SmsRechargeRequestResource;
use Filament\Resources\Pages\ManageRecords;

class ManageSmsRechargeRequests extends ManageRecords
{
    protected static string $resource = SmsRechargeRequestResource::class;

    public function getSubheading(): ?string
    {
        return 'স্কুলের admin রিচার্জ চাইলে request এখানে আসে। পেমেন্ট নিশ্চিত হলে "Credit" চাপুন - স্কুলের SMS balance-এ টাকা যোগ হবে।';
    }
}
