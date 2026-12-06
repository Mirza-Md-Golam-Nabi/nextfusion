<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\SchoolInvoice;
use App\Models\SchoolInvoicePayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolInvoicePayment>
 */
class SchoolInvoicePaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_invoice_id' => SchoolInvoice::factory(),
            'paid_on' => today(),
            'amount' => 500,
            'method' => PaymentMethod::Bkash,
            'reference' => strtoupper(fake()->bothify('??#####??#')),
        ];
    }
}
