<?php

namespace Database\Factories;

use App\Enums\SchoolFaqAudience;
use App\Models\SchoolFaq;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolFaq>
 */
class SchoolFaqFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category' => fake()->randomElement(['Marks', 'Attendance', 'Leave']),
            'question' => rtrim(fake()->sentence(), '.').'?',
            'answer' => fake()->paragraph(),
            'audience' => SchoolFaqAudience::Teacher,
            'sort_order' => fake()->numberBetween(0, 100),
            'is_active' => true,
        ];
    }

    public function forAdmins(): static
    {
        return $this->state(fn (): array => ['audience' => SchoolFaqAudience::Admin]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }
}
