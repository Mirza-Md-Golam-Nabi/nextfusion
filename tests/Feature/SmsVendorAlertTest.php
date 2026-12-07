<?php

use App\Filament\Resources\SmsVendorAlerts\Pages\ManageSmsVendorAlerts;
use App\Models\School;
use App\Models\SmsVendor;
use App\Models\SmsVendorAlert;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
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
 * Send a vendor alert exactly the way a school installation does: the raw
 * JSON body signed together with the timestamp.
 */
function sendVendorAlert(array $body, string $secret = 'test-secret'): TestResponse
{
    $rawBody = json_encode($body);
    $timestamp = (string) now()->timestamp;

    return test()->call('POST', '/api/sms-vendor-alerts', [], [], [], [
        'HTTP_X_SCHOOL_ID' => $body['school_id'] ?? '',
        'HTTP_X_TIMESTAMP' => $timestamp,
        'HTTP_X_SIGNATURE' => hash_hmac('sha256', "{$timestamp}.{$rawBody}", $secret),
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
    ], $rawBody);
}

/**
 * @return array<string, mixed>
 */
function vendorAlertBody(array $overrides = []): array
{
    return [
        'school_id' => 'school-42',
        'vendor_central_id' => null,
        'vendor_name' => 'SMS - 1',
        'response_code' => '1032',
        'message' => '[1032] ip Not whitelisted - Your ip 103.147.183.67 not Whitelisted.',
        'occurred_at' => '2026-12-08T10:00:00+06:00',
        ...$overrides,
    ];
}

it('saves a signed alert from a school and links the vendor account', function () {
    $vendor = SmsVendor::factory()->create(['name' => 'SMS - 1']);

    sendVendorAlert(vendorAlertBody(['vendor_central_id' => $vendor->id]))
        ->assertCreated()
        ->assertJson(['report_count' => 1]);

    $alert = SmsVendorAlert::sole();

    expect($alert->school_id)->toBe($this->school->id)
        ->and($alert->sms_vendor_id)->toBe($vendor->id)
        ->and($alert->response_code)->toBe('1032')
        ->and($alert->message)->toContain('103.147.183.67')
        ->and($alert->isOpen())->toBeTrue();
});

it('counts a repeat of an open problem instead of adding another alert', function () {
    sendVendorAlert(vendorAlertBody())->assertCreated();
    sendVendorAlert(vendorAlertBody(['occurred_at' => '2026-12-08T12:00:00+06:00']))
        ->assertOk()
        ->assertJson(['report_count' => 2]);

    $alert = SmsVendorAlert::sole();

    expect($alert->report_count)->toBe(2)
        ->and($alert->last_reported_at->isAfter($alert->first_reported_at))->toBeTrue();
});

it('opens a new alert for a different code, or once the old one is resolved', function () {
    SmsVendorAlert::factory()->resolved()->create(['school_id' => $this->school->id, 'response_code' => '1032']);

    sendVendorAlert(vendorAlertBody())->assertCreated();
    sendVendorAlert(vendorAlertBody(['response_code' => '1011', 'message' => '[1011] User Id not found']))->assertCreated();

    expect(SmsVendorAlert::query()->open()->count())->toBe(2);
});

it('rejects an alert with a wrong signature or for an unknown school', function (array $body, string $secret) {
    sendVendorAlert($body, $secret)->assertUnauthorized();

    expect(SmsVendorAlert::count())->toBe(0);
})->with([
    'wrong secret' => [fn () => vendorAlertBody(), 'not-the-secret'],
    'unknown school' => [fn () => vendorAlertBody(['school_id' => 'school-99']), 'test-secret'],
]);

it('shows only open alerts by default and resolves one', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    $open = SmsVendorAlert::factory()->create(['school_id' => $this->school->id]);
    $resolved = SmsVendorAlert::factory()->resolved()->create(['school_id' => $this->school->id]);

    Livewire::test(ManageSmsVendorAlerts::class)
        ->assertCanSeeTableRecords([$open])
        ->assertCanNotSeeTableRecords([$resolved])
        ->callAction(TestAction::make('resolve')->table($open))
        ->assertNotified('Resolved');

    expect($open->fresh()->resolved_at)->not->toBeNull()
        ->and($open->fresh()->resolved_by)->toBe($user->id);
});
