<?php

namespace App\Support;

class ArabicNumber
{
    private const DIGITS = [
        '0' => '٠',
        '1' => '١',
        '2' => '٢',
        '3' => '٣',
        '4' => '٤',
        '5' => '٥',
        '6' => '٦',
        '7' => '٧',
        '8' => '٨',
        '9' => '٩',
    ];

    public static function format(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        return strtr((string) $value, self::DIGITS);
    }
}
