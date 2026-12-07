<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Where a school's SMS recharge request stands on the central side.
 */
enum SmsRechargeRequestStatus: string implements HasColor, HasLabel
{
    /** Received, waiting for the payment to be confirmed. */
    case Pending = 'pending';

    /** The balance was added on the school's server. */
    case Credited = 'credited';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Credited => 'Credited',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Credited => 'success',
        };
    }
}
