<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/**
 * Where a school invoice stands. Draft and Cancelled are set by hand; the
 * three payment states follow from the recorded payments.
 */
enum InvoiceStatus: string implements HasColor, HasIcon, HasLabel
{
    case Draft = 'draft';
    case Unpaid = 'unpaid';
    case PartiallyPaid = 'partially_paid';
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    public function getLabel(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Unpaid => 'Unpaid',
            self::PartiallyPaid => 'Partially paid',
            self::Paid => 'Paid',
            self::Cancelled => 'Cancelled',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Unpaid => 'danger',
            self::PartiallyPaid => 'warning',
            self::Paid => 'success',
            self::Cancelled => 'gray',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Draft => Heroicon::OutlinedPencilSquare,
            self::Unpaid => Heroicon::OutlinedClock,
            self::PartiallyPaid => Heroicon::OutlinedAdjustmentsHorizontal,
            self::Paid => Heroicon::OutlinedCheckBadge,
            self::Cancelled => Heroicon::OutlinedNoSymbol,
        };
    }

    /**
     * Issued and still waiting for (some of) its money.
     */
    public function isOutstanding(): bool
    {
        return in_array($this, [self::Unpaid, self::PartiallyPaid], true);
    }

    /**
     * @return list<self>
     */
    public static function outstanding(): array
    {
        return [self::Unpaid, self::PartiallyPaid];
    }
}
