<?php

use App\Enums\SmsRechargeRequestStatus;
use App\Filament\Resources\SmsRechargeRequests\Pages\ManageSmsRechargeRequests;
use App\Filament\Resources\SmsRechargeRequests\SmsRechargeRequestResource;
use App\Models\School;
use App\Models\SmsRechargeRequest;
use App\Models\User;
use App\Services\School\PushSchoolSmsCreditService;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;

beforeEach(function () {
    $this->school = School::factory()->create([
        'name' => 'Al Helal Academy',
        'school_code' => 'school-42',
        'secret' => 'test-secret',
        'base_url' => 'https://school.test',
    ]);
});

/**
 * Send a recharge request exactly the way a school installation does: the
 * raw JSON body signed together with the timestamp.
 *
 * @param  array<string, string>  $overrides  headers to replace, e.g. a wrong signature
 */
function sendRechargeRequest(array $body, string $secret = 'test-secret', ?int $timestamp = null, array $overrides = []): TestResponse
{
    $rawBody = json_encode($body);
    $timestamp = (string) ($timestamp ?? now()->timestamp);

    $headers = [
        'HTTP_X_SCHOOL_ID' => $body['school_id'] ?? '',
        'HTTP_X_TIMESTAMP' => $timestamp,
        'HTTP_X_SIGNATURE' => hash_hmac('sha256', "{$timestamp}.{$rawBody}", $secret),
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        ...$overrides,
    ];

    return test()->call('POST', '/api/sms-recharge-requests', [], [], [], $headers, $rawBody);
}

/**
 * @return array<string, mixed>
 */
function rechargeRequestBody(array $overrides = []): array
{
    return [
        'school_id' => 'school-42',
        'school_name' => 'Al Helal Academy',
        'school_url' => 'https://school.test',
        'request_id' => 7,
        'amount' => 1000,
        'rate_per_sms' => 0.25,
        'estimated_sms' => 4000,
        'note' => 'bKash TrxID 8N7A6B',
        'requested_by' => ['name' => 'Head Teacher', 'phone' => '01711111111', 'email' => 'head@school.test'],
        'requested_at' => '2026-12-07T10:00:00+06:00',
        ...$overrides,
    ];
}

it('saves a signed recharge request from a school', function () {
    sendRechargeRequest(rechargeRequestBody())
        ->assertCreated()
        ->assertJson(['status' => 'pending']);

    $rechargeRequest = SmsRechargeRequest::sole();

    expect($rechargeRequest->school_id)->toBe($this->school->id)
        ->and($rechargeRequest->school_request_id)->toBe(7)
        ->and((float) $rechargeRequest->amount)->toBe(1000.0)
        ->and($rechargeRequest->estimated_sms)->toBe(4000)
        ->and($rechargeRequest->note)->toBe('bKash TrxID 8N7A6B')
        ->and($rechargeRequest->requested_by)->toBe(['name' => 'Head Teacher', 'phone' => '01711111111', 'email' => 'head@school.test'])
        ->and($rechargeRequest->status)->toBe(SmsRechargeRequestStatus::Pending);
});

it('does not save the same request twice when the school resends it', function () {
    sendRechargeRequest(rechargeRequestBody())->assertCreated();
    sendRechargeRequest(rechargeRequestBody())->assertOk();

    expect(SmsRechargeRequest::count())->toBe(1);
});

it('rejects a recharge request that is not properly signed', function (Closure $send) {
    $send()->assertUnauthorized();

    expect(SmsRechargeRequest::count())->toBe(0);
})->with([
    'wrong secret' => [fn () => sendRechargeRequest(rechargeRequestBody(), secret: 'wrong-secret')],
    'old timestamp' => [fn () => sendRechargeRequest(rechargeRequestBody(), timestamp: now()->subHour()->timestamp)],
    'no signature' => [fn () => sendRechargeRequest(rechargeRequestBody(), overrides: ['HTTP_X_SIGNATURE' => ''])],
    'unknown school' => [fn () => sendRechargeRequest(rechargeRequestBody(['school_id' => 'school-99']))],
    'body names another school' => [fn () => sendRechargeRequest(rechargeRequestBody(['school_id' => 'school-99']), overrides: ['HTTP_X_SCHOOL_ID' => 'school-42'])],
]);

it('rejects a recharge request from an inactive school', function () {
    $this->school->update(['is_active' => false]);

    sendRechargeRequest(rechargeRequestBody())->assertUnauthorized();
});

it('rejects an unusable recharge request', function (array $overrides, string $field) {
    sendRechargeRequest(rechargeRequestBody($overrides))
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'no amount' => [['amount' => null], 'amount'],
    'amount below one taka' => [['amount' => 0], 'amount'],
    'no request id' => [['request_id' => null], 'request_id'],
]);

it('lists recharge requests and shows the pending count on the menu', function () {
    $this->actingAs(User::factory()->create());

    $pending = SmsRechargeRequest::factory()->for($this->school)->create();
    $credited = SmsRechargeRequest::factory()->for($this->school)->credited()->create();

    Livewire::test(ManageSmsRechargeRequests::class)
        ->assertCanSeeTableRecords([$pending, $credited])
        ->assertActionVisible(TestAction::make('creditSmsBalance')->table($pending))
        ->assertActionHidden(TestAction::make('creditSmsBalance')->table($credited));

    expect(SmsRechargeRequestResource::getNavigationBadge())->toBe('1');
});

it('credits the school with a signed body and marks the request credited', function () {
    Http::fake(['school.test/*' => Http::response(['credited' => true, 'already_credited' => false, 'balance' => 1500, 'sms_count' => 6000], 201)]);

    $user = User::factory()->create();
    $this->actingAs($user);

    $rechargeRequest = SmsRechargeRequest::factory()->for($this->school)->create(['school_request_id' => 7, 'amount' => 1000]);

    Livewire::test(ManageSmsRechargeRequests::class)
        ->callAction(TestAction::make('creditSmsBalance')->table($rechargeRequest), ['amount' => 1200])
        ->assertHasNoFormErrors()
        ->assertNotified('Al Helal Academy: ৳1200 যোগ হয়েছে');

    Http::assertSent(function (Request $request) use ($rechargeRequest): bool {
        $expected = hash_hmac('sha256', $request->header('X-Timestamp')[0].'.'.$request->body(), 'test-secret');

        return $request->url() === 'https://school.test/api/central/sms-credit'
            && $request->method() === 'POST'
            && $request['amount'] === 1200
            && $request['reference'] === "central-recharge-{$rechargeRequest->id}"
            && $request['recharge_request_id'] === 7
            && $request->header('X-Signature')[0] === $expected;
    });

    $rechargeRequest->refresh();

    expect($rechargeRequest->status)->toBe(SmsRechargeRequestStatus::Credited)
        ->and((float) $rechargeRequest->credited_amount)->toBe(1200.0)
        ->and($rechargeRequest->credited_by)->toBe($user->id)
        ->and($rechargeRequest->credited_at)->not->toBeNull();
});

it('keeps the request pending and says why when the school cannot be credited', function (Closure $fake, string $expected) {
    $fake();
    $this->actingAs(User::factory()->create());

    $rechargeRequest = SmsRechargeRequest::factory()->for($this->school)->create();

    Livewire::test(ManageSmsRechargeRequests::class)
        ->callAction(TestAction::make('creditSmsBalance')->table($rechargeRequest), ['amount' => 1000])
        ->assertNotified();

    expect($rechargeRequest->refresh()->status)->toBe(SmsRechargeRequestStatus::Pending);

    $failure = rescue(fn () => app(PushSchoolSmsCreditService::class)->handle($rechargeRequest, 1000), fn (Throwable $e) => $e, report: false);

    expect(PushSchoolSmsCreditService::describeFailure($failure))->toContain($expected);
})->with([
    'school refuses the signature' => [fn () => Http::fake(['school.test/*' => Http::response(['message' => 'This action is unauthorized.'], 403)]), '403'],
    'school rejects the credit' => [fn () => Http::fake(['school.test/*' => Http::response(['message' => 'Invalid.'], 422)]), '422'],
    'school server is down' => [fn () => Http::fake(fn () => throw new ConnectionException('timed out')), 'সংযোগ করা যায়নি'],
    'answer has no balance' => [fn () => Http::fake(['school.test/*' => Http::response(['hello' => 'world'])]), 'প্রত্যাশিত মতো নয়'],
]);
