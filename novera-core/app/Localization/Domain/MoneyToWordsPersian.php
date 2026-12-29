<?php

declare(strict_types=1);

namespace App\Localization\Domain;

final class MoneyToWordsPersian
{
    /** @var list<string> */
    private const array ONES = ['', 'یک', 'دو', 'سه', 'چهار', 'پنج', 'شش', 'هفت', 'هشت', 'نه'];

    /** @var list<string> */
    private const array TEENS = ['ده', 'یازده', 'دوازده', 'سیزده', 'چهارده', 'پانزده', 'شانزده', 'هفده', 'هجده', 'نوزده'];

    /** @var list<string> */
    private const array TENS = ['', '', 'بیست', 'سی', 'چهل', 'پنجاه', 'شصت', 'هفتاد', 'هشتاد', 'نود'];

    /** @var list<string> */
    private const array HUNDREDS = ['', 'صد', 'دویست', 'سیصد', 'چهارصد', 'پانصد', 'ششصد', 'هفتصد', 'هشتصد', 'نهصد'];

    /** @var list<string> */
    private const array SCALES = ['', 'هزار', 'میلیون', 'میلیارد', 'تریلیون'];

    public function convert(int $amount, string $unit = 'ریال'): string
    {
        if ($amount === 0) {
            return "صفر {$unit}";
        }

        $prefix = $amount < 0 ? 'منفی ' : '';
        $num = abs($amount);
        $chunks = [];
        $scaleIdx = 0;

        while ($num > 0 && $scaleIdx < count(self::SCALES)) {
            $chunk = $num % 1000;
            if ($chunk > 0) {
                $words = $this->threeDigitsToWords($chunk);
                $scale = self::SCALES[$scaleIdx];
                $chunks[] = $scale !== '' ? "{$words} {$scale}" : $words;
            }
            $num = intdiv($num, 1000);
            $scaleIdx++;
        }

        return $prefix.implode(' و ', array_reverse($chunks))." {$unit}";
    }

    private function threeDigitsToWords(int $number): string
    {
        $parts = [];
        $hundreds = intdiv($number, 100);
        $rest = $number % 100;

        if ($hundreds > 0) {
            $parts[] = self::HUNDREDS[$hundreds];
        }

        if ($rest >= 10 && $rest <= 19) {
            $parts[] = self::TEENS[$rest - 10];
        } else {
            $tens = intdiv($rest, 10);
            $ones = $rest % 10;
            if ($tens > 0) {
                $parts[] = self::TENS[$tens];
            }
            if ($ones > 0) {
                $parts[] = self::ONES[$ones];
            }
        }

        return implode(' و ', $parts);
    }
}
