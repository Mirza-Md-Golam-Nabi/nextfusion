<?php

namespace App\Services\School;

use App\Models\School;
use App\Models\SmsResponseCode;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use RuntimeException;
use Throwable;

class PushSchoolSmsResponseCodesService
{
    public function __construct(private SchoolClient $client) {}

    /**
     * এখানকার পুরো response code তালিকা স্কুলের সার্ভারে পাঠায় — স্কুল তার
     * টেবিলটা হুবহু এই তালিকার মতো করে নেয় (নেই এমন কোড মুছে যায়)। স্কুলের
     * admin panel থেকে কোড বদলানো যায় না। পুরো JSON body স্কুলের secret দিয়ে
     * সই করা থাকে।
     *
     * @return int how many codes the school now has, as it reported back
     *
     * @throws RuntimeException when the school has no base URL, or answers with something unusable
     * @throws ConnectionException|RequestException when the school cannot be reached or refuses the request
     */
    public function handle(School $school): int
    {
        return $this->client->postList($school, config('schools.sms_response_codes_path'), ['codes' => SmsResponseCode::payload()]);
    }

    /**
     * A message fit to show an admin for whatever went wrong while pushing.
     */
    public static function describeFailure(Throwable $exception): string
    {
        return match (true) {
            $exception instanceof RequestException && $exception->response->status() === 422 => 'স্কুল তালিকাটা গ্রহণ করেনি (422) — হয়তো স্কুলের সফটওয়্যার পুরনো, নতুন প্রোভাইডার চেনে না।',
            default => PushSchoolSmsRateService::describeFailure($exception),
        };
    }
}
