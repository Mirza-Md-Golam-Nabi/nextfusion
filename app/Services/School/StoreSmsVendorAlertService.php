<?php

namespace App\Services\School;

use App\Models\School;
use App\Models\SmsVendor;
use App\Models\SmsVendorAlert;
use Illuminate\Support\Carbon;

class StoreSmsVendorAlertService
{
    /**
     * স্কুলের পাঠানো "SMS vendor অ্যাকাউন্টে সমস্যা" রিপোর্ট সেভ করে। একই স্কুল,
     * একই vendor ও একই কোডের সমাধান-না-হওয়া alert থাকলে নতুন রেকর্ড হয় না -
     * সেটার report_count আর last_reported_at বাড়ে।
     *
     * @param  array{vendor_central_id?: int|string|null, vendor_name: string, response_code?: string|null, message: string, occurred_at?: string|null}  $payload
     */
    public function handle(School $school, array $payload): SmsVendorAlert
    {
        $vendorId = filled($payload['vendor_central_id'] ?? null)
            ? SmsVendor::query()->whereKey((int) $payload['vendor_central_id'])->value('id')
            : null;
        $responseCode = filled($payload['response_code'] ?? null) ? (string) $payload['response_code'] : null;
        $reportedAt = filled($payload['occurred_at'] ?? null)
            ? Carbon::parse($payload['occurred_at'])->setTimezone(config('app.timezone'))
            : now();

        $openAlert = SmsVendorAlert::query()
            ->open()
            ->where('school_id', $school->id)
            ->where('vendor_name', $payload['vendor_name'])
            ->where('response_code', $responseCode)
            ->latest('id')
            ->first();

        if ($openAlert) {
            $openAlert->update([
                'sms_vendor_id' => $vendorId ?? $openAlert->sms_vendor_id,
                'message' => $payload['message'],
                'report_count' => $openAlert->report_count + 1,
                'last_reported_at' => $reportedAt,
            ]);

            return $openAlert;
        }

        return SmsVendorAlert::create([
            'school_id' => $school->id,
            'sms_vendor_id' => $vendorId,
            'vendor_name' => $payload['vendor_name'],
            'response_code' => $responseCode,
            'message' => $payload['message'],
            'first_reported_at' => $reportedAt,
            'last_reported_at' => $reportedAt,
        ]);
    }
}
