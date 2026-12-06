<?php

namespace App\Services\Invoice;

use App\Enums\InvoiceItemType;
use App\Enums\InvoiceStatus;
use App\Models\School;
use App\Models\SchoolInvoice;
use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Builds a draft invoice for one school and one month: the student count the
 * school reported for that month times its per-student rate.
 */
class CreateMonthlyInvoiceService
{
    public const DEFAULT_DUE_DAYS = 10;

    /**
     * @throws RuntimeException when the school cannot be billed for that month
     */
    public function handle(School $school, int $year, int $month): SchoolInvoice
    {
        if ($school->rate_per_student === null) {
            throw new RuntimeException("{$school->name}-এর প্রতি student চার্জ ঠিক করা নেই।");
        }

        if (self::hasInvoiceFor($school, $year, $month)) {
            throw new RuntimeException("{$school->name}-এর ".self::monthLabel($year, $month).'-এর ইনভয়েস আগেই তৈরি হয়েছে।');
        }

        $report = $school->reportFor($year, $month);

        if ($report === null) {
            throw new RuntimeException("{$school->name} ".self::monthLabel($year, $month).'-এর student সংখ্যা এখনো পাঠায়নি।');
        }

        return DB::transaction(function () use ($school, $year, $month, $report): SchoolInvoice {
            $invoice = $school->invoices()->create([
                ...self::billToFor($school),
                ...self::defaultDates(),
                'billing_year' => $year,
                'billing_month' => $month,
                'vat_percent' => (float) (Setting::get('invoice_vat_percent') ?: 0),
                'notes' => Setting::get('invoice_default_notes'),
            ]);

            $invoice->items()->create(self::studentFeeItem($year, $month, $report->total_students, (string) $school->rate_per_student));

            return $invoice->refresh();
        });
    }

    /**
     * A school is billed once per month — a cancelled invoice frees the month again.
     */
    public static function hasInvoiceFor(School $school, int $year, int $month): bool
    {
        return $school->invoices()
            ->where('billing_year', $year)
            ->where('billing_month', $month)
            ->where('status', '!=', InvoiceStatus::Cancelled)
            ->exists();
    }

    /**
     * The school's billing details as they are now, copied onto the invoice so
     * a later rename does not change an issued bill.
     *
     * @return array{bill_to_name: string, bill_to_contact_person: ?string, bill_to_phone: ?string, bill_to_email: ?string, bill_to_address: ?string}
     */
    public static function billToFor(School $school): array
    {
        return [
            'bill_to_name' => $school->name,
            'bill_to_contact_person' => $school->billing_contact_person,
            'bill_to_phone' => $school->billing_phone,
            'bill_to_email' => $school->billing_email,
            'bill_to_address' => $school->billing_address,
        ];
    }

    /**
     * @return array{issue_date: string, due_date: string}
     */
    public static function defaultDates(): array
    {
        $dueDays = (int) (Setting::get('invoice_due_days') ?: self::DEFAULT_DUE_DAYS);

        return [
            'issue_date' => today()->toDateString(),
            'due_date' => today()->addDays($dueDays)->toDateString(),
        ];
    }

    /**
     * @return array{type: InvoiceItemType, description: string, quantity: int, unit: string, unit_price: string, sort: int}
     */
    public static function studentFeeItem(int $year, int $month, int $students, string $ratePerStudent): array
    {
        return [
            'type' => InvoiceItemType::StudentFee,
            'description' => 'School Management Software — monthly service fee ('.self::monthLabel($year, $month).')',
            'quantity' => $students,
            'unit' => InvoiceItemType::StudentFee->defaultUnit(),
            'unit_price' => $ratePerStudent,
            'sort' => 0,
        ];
    }

    public static function monthLabel(int $year, int $month): string
    {
        return Carbon::create($year, $month)->format('F Y');
    }
}
