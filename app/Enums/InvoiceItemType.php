<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * What a line on a school invoice charges for. Student, teacher and staff fee
 * are the monthly per-head charges filled from the school's report; the rest
 * are the other bills added on top.
 */
enum InvoiceItemType: string implements HasLabel
{
    case StudentFee = 'student_fee';
    case TeacherFee = 'teacher_fee';
    case StaffFee = 'staff_fee';
    case Setup = 'setup';
    case Sms = 'sms';
    case Hosting = 'hosting';
    case Service = 'service';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::StudentFee => 'Student fee',
            self::TeacherFee => 'Teacher fee',
            self::StaffFee => 'Staff fee',
            self::Setup => 'Setup / Installation',
            self::Sms => 'SMS recharge',
            self::Hosting => 'Hosting / Domain',
            self::Service => 'Service / Customization',
            self::Other => 'Other',
        };
    }

    /**
     * The unit printed next to the quantity when none is given.
     */
    public function defaultUnit(): ?string
    {
        return match ($this) {
            self::StudentFee => 'student',
            self::TeacherFee => 'teacher',
            self::StaffFee => 'staff',
            self::Sms => 'SMS',
            default => null,
        };
    }

    /**
     * The monthly per-head lines, in the order they sit at the top of an invoice.
     *
     * @return list<self>
     */
    public static function headcountFees(): array
    {
        return [self::StudentFee, self::TeacherFee, self::StaffFee];
    }

    /**
     * Every type except the per-head school fees — what a custom invoice offers.
     *
     * @return array<string, string>
     */
    public static function otherBillOptions(): array
    {
        return collect(self::cases())
            ->reject(fn (self $type): bool => $type->isHeadcountFee())
            ->mapWithKeys(fn (self $type): array => [$type->value => $type->getLabel()])
            ->all();
    }

    public function isHeadcountFee(): bool
    {
        return in_array($this, self::headcountFees(), true);
    }
}
