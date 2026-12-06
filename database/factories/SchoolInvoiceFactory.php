<?php

namespace Database\Factories;

use App\Enums\InvoiceItemType;
use App\Models\School;
use App\Models\SchoolInvoice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolInvoice>
 */
class SchoolInvoiceFactory extends Factory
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
            'billing_year' => now()->year,
            'billing_month' => now()->month,
            'issue_date' => today(),
            'due_date' => today()->addDays(10),
            'bill_to_name' => fake()->company().' School',
            'bill_to_contact_person' => fake()->name(),
            'bill_to_phone' => '01'.fake()->numerify('#########'),
            'bill_to_email' => fake()->safeEmail(),
            'bill_to_address' => fake()->address(),
        ];
    }

    /**
     * Adds one student-fee line: students × rate.
     */
    public function withStudentFee(int $students = 200, float $ratePerStudent = 10): static
    {
        return $this->afterCreating(function (SchoolInvoice $invoice) use ($students, $ratePerStudent): void {
            $invoice->items()->create([
                'type' => InvoiceItemType::StudentFee,
                'description' => 'School Management Software — monthly service fee',
                'quantity' => $students,
                'unit' => 'student',
                'unit_price' => $ratePerStudent,
            ]);
        });
    }

    /**
     * Issued with a number and waiting for payment.
     */
    public function issued(): static
    {
        return $this->afterCreating(fn (SchoolInvoice $invoice) => $invoice->issue());
    }
}
