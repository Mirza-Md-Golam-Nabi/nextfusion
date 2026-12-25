<?php

namespace App\Services\School;

use App\Models\School;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * The one place a request to a school's server is built: its base URL, the
 * signature made with its secret, and the timeouts.
 */
class SchoolClient
{
    public function __construct(private SchoolRequestSignature $signature) {}

    /**
     * GETs from a school. There is no body, so the school code is signed.
     *
     * @throws RuntimeException when the school has no base URL
     * @throws ConnectionException|RequestException when the school cannot be reached or refuses the request
     */
    public function get(School $school, string $path): Response
    {
        return $this->request($school, $school->school_code)->get($path)->throw();
    }

    /**
     * POSTs JSON to a school with the whole body signed, and returns the one
     * value of its answer that confirms what it saved.
     *
     * @param  array<string, mixed>  $payload
     * @param  Closure(mixed): bool  $isUsable  whether the confirming value is what was expected
     *
     * @throws RuntimeException when the school has no base URL, or answers with something unusable
     * @throws ConnectionException|RequestException when the school cannot be reached or refuses the request
     */
    public function post(School $school, string $path, array $payload, string $answerKey, Closure $isUsable): mixed
    {
        $body = json_encode($payload);

        $answer = $this->request($school, $body)
            ->withBody($body, 'application/json')
            ->post($path)
            ->throw()
            ->json($answerKey);

        if (! $isUsable($answer)) {
            throw new RuntimeException('স্কুলের উত্তরটা প্রত্যাশিত মতো নয়।');
        }

        return $answer;
    }

    /**
     * POSTs a full list the school copies exactly.
     *
     * @param  array<string, mixed>  $payload
     * @return int how many entries the school now has, as it reported back
     *
     * @throws RuntimeException when the school has no base URL, or answers with something unusable
     * @throws ConnectionException|RequestException when the school cannot be reached or refuses the request
     */
    public function postList(School $school, string $path, array $payload): int
    {
        return $this->post($school, $path, $payload, 'synced', is_int(...));
    }

    private function request(School $school, string $signedContent): PendingRequest
    {
        if (! $school->hasBaseUrl()) {
            throw new RuntimeException('এই স্কুলের Base URL দেওয়া নেই।');
        }

        $timestamp = (string) now()->timestamp;

        return Http::baseUrl($school->base_url)
            ->withHeaders([
                'X-Timestamp' => $timestamp,
                'X-Signature' => $this->signature->sign($school->secret, $timestamp, $signedContent),
            ])
            ->acceptJson()
            ->connectTimeout(config('schools.pull_connect_timeout_seconds'))
            ->timeout(config('schools.pull_timeout_seconds'));
    }
}
