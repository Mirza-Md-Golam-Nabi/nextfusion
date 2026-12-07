<?php

namespace App\Services\School;

use App\Models\School;
use App\Models\SmsRechargeRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

class StoreSmsRechargeRequestService
{
    /**
     * স্কুলের পাঠানো রিচার্জ request সেভ করে। স্কুল একই request আবার পাঠালে
     * (Resend) নতুন রেকর্ড হয় না - আগেরটাই ফেরত আসে।
     *
     * @param  array{request_id: int|string, amount: float|int|string, rate_per_sms?: float|int|string|null, estimated_sms?: int|null, note?: string|null, requested_by?: array<string, string|null>|null, requested_at?: string|null}  $payload
     */
    public function handle(School $school, array $payload): SmsRechargeRequest
    {
        $requestedBy = Arr::only($payload['requested_by'] ?? [], ['name', 'phone', 'email']);

        return SmsRechargeRequest::firstOrCreate(
            [
                'school_id' => $school->id,
                'school_request_id' => (int) $payload['request_id'],
            ],
            [
                'amount' => round((float) $payload['amount'], 2),
                'rate_per_sms' => $payload['rate_per_sms'] ?? null,
                'estimated_sms' => $payload['estimated_sms'] ?? null,
                'note' => filled($payload['note'] ?? null) ? $payload['note'] : null,
                'requested_by' => $requestedBy !== [] ? $requestedBy : null,
                'requested_at' => filled($payload['requested_at'] ?? null)
                    ? Carbon::parse($payload['requested_at'])->setTimezone(config('app.timezone'))
                    : now(),
            ],
        );
    }
}
