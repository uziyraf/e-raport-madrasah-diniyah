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

    private const PARALLELS = [
        'A' => 'أ',
        'B' => 'ب',
        'C' => 'ج',
        'D' => 'د',
        'E' => 'هـ',
        'F' => 'و',
        'G' => 'ز',
        'H' => 'ح',
        'I' => 'ط',
        'J' => 'ي',
    ];

    private const ATTITUDES = [
        'Sangat Baik' => 'أ',
        'Baik' => 'ب',
        'Cukup' => 'ج',
        'Perlu Bimbingan' => 'د',
    ];

    public static function format(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        return strtr((string) $value, self::DIGITS);
    }

    public static function formatClass($schoolClass): string
    {
        if (! $schoolClass) {
            return '-';
        }

        $level = $schoolClass->level;
        $gradeLevel = $schoolClass->grade_level;
        $parallel = strtoupper((string) ($schoolClass->parallel_name ?? ''));
        $levelName = $level?->arabic_name ?: $level?->name;

        if ($gradeLevel && $levelName && $parallel !== '') {
            $parallelAr = self::PARALLELS[$parallel] ?? $parallel;

            return trim(self::format($gradeLevel).' '.$levelName.' '.$parallelAr);
        }

        $fallbackLevel = $levelName ?: '';
        $fallbackName = (string) ($schoolClass->name ?? '-');

        return trim(self::format($fallbackLevel.' '.$fallbackName));
    }

    public static function formatAttitude(?string $value): string
    {
        if ($value === null || trim($value) === '' || $value === '-') {
            return '-';
        }

        return self::ATTITUDES[trim($value)] ?? $value;
    }
}
