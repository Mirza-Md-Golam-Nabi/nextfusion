<?php

use App\Services\Invoice\AmountInWords;

it('spells taka amounts in the lakh and crore system', function (string|int|float $amount, string $words) {
    expect(AmountInWords::taka($amount))->toBe($words);
})->with([
    [0, 'Zero Taka Only'],
    [7, 'Seven Taka Only'],
    ['2500.00', 'Two Thousand Five Hundred Taka Only'],
    [125000, 'One Lakh Twenty-Five Thousand Taka Only'],
    ['1234.50', 'One Thousand Two Hundred Thirty-Four Taka and Fifty Paisa Only'],
    [23456789, 'Two Crore Thirty-Four Lakh Fifty-Six Thousand Seven Hundred Eighty-Nine Taka Only'],
]);
