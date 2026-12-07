<?php

namespace App\Filament\Resources\SmsVendorAlerts\Pages;

use App\Filament\Resources\SmsVendorAlerts\SmsVendorAlertResource;
use Filament\Resources\Pages\ManageRecords;

class ManageSmsVendorAlerts extends ManageRecords
{
    protected static string $resource = SmsVendorAlertResource::class;

    public function getSubheading(): ?string
    {
        return 'কোনো স্কুলে SMS vendor অ্যাকাউন্টের কারণে (IP whitelist নেই, ভুল API key, balance শেষ...) SMS আটকালে স্কুল এখানে জানায়। প্রোভাইডারে বা SMS Vendors-এ ঠিক করে "Resolve" চাপুন।';
    }
}
