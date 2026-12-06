<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * What a line on a school invoice charges for. Student fee is the monthly
 * per-student charge; the rest are the other bills added on top.
 */
enum InvoiceItemType: string implements HasLabel
{
    case StudentFee = 'student_fee';
    case Setup = 'setup';
    case Sms = 'sms';
    case Hosting = 'hosting';
    case Service = 'service';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::StudentFee => 'Student fee',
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
            self::Sms => 'SMS',
            default => null,
        };
    }
}
