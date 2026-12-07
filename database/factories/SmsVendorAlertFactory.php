<?php

namespace Database\Factories;

use App\Models\School;
use App\Models\SmsVendorAlert;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SmsVendorAlert>
 */
class SmsVendorAlertFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'sms_vendor_id' => null,
            'vendor_name' => 'SMS - 1',
            'response_code' => '1032',
            'message' => '[1032] ip Not whitelisted - Your ip 103.147.183.67 not Whitelisted.',
            'report_count' => 1,
            'first_reported_at' => now(),
            'last_reported_at' => now(),
            'resolved_at' => null,
        ];
    }

    /**
     * An alert someone already marked as fixed.
     */
    public function resolved(): static
    {
        return $this->state(fn (array $attributes) => [
            'resolved_at' => now(),
        ]);
    }
}
