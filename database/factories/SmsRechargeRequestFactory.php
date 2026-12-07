<?php

namespace Database\Factories;

use App\Enums\SmsRechargeRequestStatus;
use App\Models\School;
use App\Models\SmsRechargeRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SmsRechargeRequest>
 */
class SmsRechargeRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $amount = fake()->randomElement([500, 1000, 2000, 5000]);

        return [
            'school_id' => School::factory(),
            'school_request_id' => fake()->unique()->numberBetween(1, 100000),
            'amount' => $amount,
            'rate_per_sms' => 0.25,
            'estimated_sms' => (int) floor($amount / 0.25),
            'note' => null,
            'requested_by' => ['name' => fake()->name(), 'phone' => '01700000000', 'email' => fake()->safeEmail()],
            'requested_at' => now(),
            'status' => SmsRechargeRequestStatus::Pending,
        ];
    }

    /**
     * A request whose balance was already added on the school's server.
     */
    public function credited(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => SmsRechargeRequestStatus::Credited,
            'credited_amount' => $attributes['amount'],
            'credited_at' => now(),
        ]);
    }
}
