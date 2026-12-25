<?php

namespace App\Services\Invoice;

use App\Enums\InvoiceItemType;
use App\Enums\InvoiceStatus;
use App\Models\School;
use App\Models\SchoolInvoice;
use App\Models\SchoolStudentReport;
use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Builds a draft invoice for one school and one month: the student, teacher
 * and staff counts the school reported for that month, each times its
 * per-student rate (one rate for every head).
 */
class CreateMonthlyInvoiceService
{
    public const DEFAULT_DUE_DAYS = 10;

    /**
     * @param  ?int  $signatureId  the authorized signature to print, or null for a blank line
     *
     * @throws RuntimeException when the school cannot be billed for that month
     */
    public function handle(School $school, int $year, int $month, ?int $signatureId = null): SchoolInvoice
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

        return DB::transaction(function () use ($school, $year, $month, $report, $signatureId): SchoolInvoice {
            $invoice = $school->invoices()->create([
                ...self::billToFor($school),
                ...self::defaultDates(),
                'billing_year' => $year,
                'billing_month' => $month,
                ...self::defaultTerms(),
                'invoice_signature_id' => $signatureId,
            ]);

            $invoice->items()->createMany(self::headcountFeeItems($year, $month, $report, (string) $school->rate_per_student));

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
     * The VAT and notes from Site settings every new invoice starts with.
     *
     * @return array{vat_percent: float, notes: ?string}
     */
    public static function defaultTerms(): array
    {
        return [
            'vat_percent' => (float) (Setting::get('invoice_vat_percent') ?: 0),
            'notes' => Setting::get('invoice_default_notes'),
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
     * The month's per-head lines: students always, then teachers and staff when
     * the school reported more than none of them. A school on an older version
     * sends no teacher/staff count — those lines are left out rather than
     * holding up the student bill; the admin can add them by hand.
     *
     * @return list<array{type: InvoiceItemType, description: string, quantity: ?int, unit: string, unit_price: string, sort: int}>
     */
    public static function headcountFeeItems(int $year, int $month, SchoolStudentReport $report, string $ratePerHead): array
    {
        return collect(self::reportedHeadcounts($report))
            ->filter(fn (?int $count, string $type): bool => $type === InvoiceItemType::StudentFee->value || $count > 0)
            ->map(fn (?int $count, string $type): array => self::headcountFeeItem(InvoiceItemType::from($type), $year, $month, $count, $ratePerHead))
            ->values()
            ->all();
    }

    /**
     * Each per-head line type with the count the report gives for it (null when unknown).
     *
     * @return array<string, ?int>
     */
    public static function reportedHeadcounts(?SchoolStudentReport $report): array
    {
        return [
            InvoiceItemType::StudentFee->value => $report?->total_students,
            InvoiceItemType::TeacherFee->value => $report?->total_teachers,
            InvoiceItemType::StaffFee->value => $report?->total_staff,
        ];
    }

    /**
     * One per-head line — a null count leaves the quantity for the admin to fill.
     *
     * @return array{type: InvoiceItemType, description: string, quantity: ?int, unit: string, unit_price: string, sort: int}
     */
    public static function headcountFeeItem(InvoiceItemType $type, int $year, int $month, ?int $count, string $ratePerHead): array
    {
        $heads = match ($type) {
            InvoiceItemType::TeacherFee => 'teachers',
            InvoiceItemType::StaffFee => 'staff',
            default => 'students',
        };

        return [
            'type' => $type,
            'description' => "School Management Software — monthly service fee for {$heads} (".self::monthLabel($year, $month).')',
            'quantity' => $count,
            'unit' => $type->defaultUnit(),
            'unit_price' => $ratePerHead,
            'sort' => array_search($type, InvoiceItemType::headcountFees(), true),
        ];
    }

    public static function monthLabel(int $year, int $month): string
    {
        return Carbon::create($year, $month)->format('F Y');
    }
}
