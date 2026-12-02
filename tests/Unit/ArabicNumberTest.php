<?php

namespace Tests\Unit;

use App\Support\ArabicNumber;
use PHPUnit\Framework\TestCase;

class ArabicNumberTest extends TestCase
{
    public function test_formats_ascii_digits_to_arabic_indic_digits(): void
    {
        $this->assertSame('١٢٣', ArabicNumber::format('123'));
        $this->assertSame('٨٧.٥', ArabicNumber::format(87.5));
        $this->assertSame('٢٠٢٦/٢٠٢٧', ArabicNumber::format('2026/2027'));
    }

    public function test_keeps_empty_scores_as_dash(): void
    {
        $this->assertSame('-', ArabicNumber::format(null));
        $this->assertSame('-', ArabicNumber::format(''));
    }

    public function test_keeps_non_numeric_text_unchanged(): void
    {
        $this->assertSame('A+', ArabicNumber::format('A+'));
        $this->assertSame('Baik', ArabicNumber::format('Baik'));
    }

    public function test_formats_attitude_labels_to_arabic_letters(): void
    {
        $this->assertSame('أ', ArabicNumber::formatAttitude('Sangat Baik'));
        $this->assertSame('ب', ArabicNumber::formatAttitude('Baik'));
        $this->assertSame('ج', ArabicNumber::formatAttitude('Cukup'));
        $this->assertSame('د', ArabicNumber::formatAttitude('Perlu Bimbingan'));
        $this->assertSame('-', ArabicNumber::formatAttitude(null));
        $this->assertSame('Lainnya', ArabicNumber::formatAttitude('Lainnya'));
    }
}
