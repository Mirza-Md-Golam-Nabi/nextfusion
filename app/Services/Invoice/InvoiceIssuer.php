<?php

namespace App\Services\Invoice;

use App\Models\Setting;

/**
 * The "From" side of every invoice — NextFusion's own details, taken from
 * Site settings so they are changed in one place.
 */
final readonly class InvoiceIssuer
{
    public function __construct(
        public string $name,
        public ?string $address,
        public ?string $phone,
        public ?string $email,
        public ?string $website,
        public ?string $bin,
        public ?string $paymentInstructions,
        public ?string $signatoryName,
        public string $signatoryTitle,
    ) {}

    public static function fromSettings(): self
    {
        return new self(
            name: Setting::get('invoice_company_name') ?: Setting::get('site_name') ?: (string) config('app.name'),
            address: Setting::get('invoice_company_address') ?: Setting::translated('address', 'en'),
            phone: Setting::get('contact_phone'),
            email: Setting::get('contact_email'),
            website: parse_url((string) config('app.url'), PHP_URL_HOST) ?: null,
            bin: Setting::get('invoice_bin'),
            paymentInstructions: Setting::get('invoice_payment_instructions'),
            signatoryName: Setting::get('invoice_signatory_name'),
            signatoryTitle: Setting::get('invoice_signatory_title') ?: 'Authorized Signatory',
        );
    }
}
