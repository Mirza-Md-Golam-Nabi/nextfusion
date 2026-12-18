<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Who a school FAQ is written for. The values must match the school app's
 * own FaqAudience enum - a school rejects a list with an audience it does
 * not know. The school's admin panel shows every FAQ; its teacher panel
 * shows only the teacher ones.
 */
enum SchoolFaqAudience: string implements HasLabel
{
    case Admin = 'admin';
    case Teacher = 'teacher';

    public function getLabel(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Teacher => 'Teacher',
        };
    }
}
