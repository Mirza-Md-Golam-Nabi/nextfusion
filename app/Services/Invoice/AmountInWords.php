<?php

namespace App\Services\Invoice;

/**
 * Spells a taka amount the way Bangladeshi invoices do, in the lakh/crore
 * system: 125000.50 → "One Lakh Twenty-Five Thousand Taka and Fifty Paisa Only".
 */
class AmountInWords
{
    private const ONES = [
        '', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
        'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen',
    ];

    private const TENS = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

    public static function taka(string|int|float $amount): string
    {
        $paisaTotal = (int) round(((float) $amount) * 100);
        $taka = intdiv($paisaTotal, 100);
        $paisa = $paisaTotal % 100;

        $words = ($taka === 0 ? 'Zero' : self::integerToWords($taka)).' Taka';

        if ($paisa > 0) {
            $words .= ' and '.self::belowHundred($paisa).' Paisa';
        }

        return $words.' Only';
    }

    private static function integerToWords(int $number): string
    {
        $parts = [];

        foreach ([10000000 => 'Crore', 100000 => 'Lakh', 1000 => 'Thousand', 100 => 'Hundred'] as $size => $name) {
            if ($number >= $size) {
                $count = intdiv($number, $size);
                $parts[] = ($size === 10000000 ? self::integerToWords($count) : self::belowHundred($count)).' '.$name;
                $number %= $size;
            }
        }

        if ($number > 0) {
            $parts[] = self::belowHundred($number);
        }

        return implode(' ', $parts);
    }

    private static function belowHundred(int $number): string
    {
        if ($number < 20) {
            return self::ONES[$number];
        }

        $ones = $number % 10;

        return self::TENS[intdiv($number, 10)].($ones > 0 ? '-'.self::ONES[$ones] : '');
    }
}
