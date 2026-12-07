<?php

namespace App\Services\School;

use App\Enums\SmsRechargeRequestStatus;
use App\Models\SmsRechargeRequest;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class PushSchoolSmsCreditService
{
    public function __construct(private SchoolRequestSignature $signature) {}

    /**
     * পেমেন্ট নিশ্চিত হওয়ার পর স্কুলের সার্ভারে SMS balance যোগ করে, তারপর
     * request-টা Credited করে। একই reference যায় বলে আবার চাপলেও স্কুলে balance
     * দুবার যোগ হয় না। পুরো JSON body স্কুলের secret দিয়ে সই করা থাকে।
     *
     * @return float the school's SMS balance after the credit, as it reported back
     *
     * @throws RuntimeException when the school has no base URL, or answers with something unusable
     * @throws ConnectionException|RequestException when the school cannot be reached or refuses the request
     */
    public function handle(SmsRechargeRequest $rechargeRequest, float $amount, ?User $creditedBy = null): float
    {
        // Loaded fresh: a list page may have loaded the school with only its name.
        $school = $rechargeRequest->school()->firstOrFail();

        if (blank($school->base_url)) {
            throw new RuntimeException('এই স্কুলের Base URL দেওয়া নেই।');
        }

        $body = json_encode([
            'amount' => round($amount, 2),
            'reference' => $rechargeRequest->creditReference(),
            'recharge_request_id' => $rechargeRequest->school_request_id,
            'note' => 'SMS recharge',
        ]);
        $timestamp = (string) now()->timestamp;

        $response = Http::withHeaders([
            'X-Timestamp' => $timestamp,
            'X-Signature' => $this->signature->sign($school->secret, $timestamp, $body),
        ])
            ->acceptJson()
            ->withBody($body, 'application/json')
            ->connectTimeout(config('schools.pull_connect_timeout_seconds'))
            ->timeout(config('schools.pull_timeout_seconds'))
            ->post(rtrim($school->base_url, '/').config('schools.sms_credit_path'))
            ->throw();

        $balance = $response->json('balance');

        if (! is_numeric($balance)) {
            throw new RuntimeException('স্কুলের উত্তরটা প্রত্যাশিত মতো নয়।');
        }

        $rechargeRequest->update([
            'status' => SmsRechargeRequestStatus::Credited,
            'credited_amount' => round($amount, 2),
            'credited_at' => now(),
            'credited_by' => $creditedBy?->id,
        ]);

        return (float) $balance;
    }

    /**
     * A message fit to show an admin for whatever went wrong while crediting.
     */
    public static function describeFailure(Throwable $exception): string
    {
        return match (true) {
            $exception instanceof RequestException && $exception->response->status() === 422 => 'স্কুল credit গ্রহণ করেনি (422) - হয়তো স্কুলে এই request আর নেই, অথবা টাকার পরিমাণ সীমার বাইরে।',
            default => PushSchoolSmsRateService::describeFailure($exception),
        };
    }
}
