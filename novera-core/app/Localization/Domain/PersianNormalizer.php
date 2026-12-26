<?php

declare(strict_types=1);

namespace App\Localization\Domain;

final class PersianNormalizer
{
    private const array CHAR_MAP = [
        'ي' => 'ی',
        'ى' => 'ی',
        'ئ' => 'ئ',
        'ك' => 'ک',
        'ة' => 'ه',
        'أ' => 'ا',
        'إ' => 'ا',
        'آ' => 'آ',
        'ؤ' => 'و',
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
    ];

    private const array PERSIAN_DIGITS = [
        '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
        '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
    ];

    public static function normalize(string $input, bool $stripDiacritics = true): string
    {
        $text = strtr($input, self::CHAR_MAP);

        if ($stripDiacritics) {
            $text = (string) preg_replace('/[\x{0640}\x{064B}-\x{065F}\x{0670}]/u', '', $text);
        }

        $text = (string) preg_replace('/\x{200C}+/u', "\u{200C}", $text);
        $text = (string) preg_replace('/[ \t]+/u', ' ', $text);

        return trim($text);
    }

    public static function forSearch(string $input): string
    {
        $text = self::normalize($input, stripDiacritics: true);
        $text = str_replace(['آ', "\u{200C}"], ['ا', ''], $text);
        $text = (string) preg_replace('/[^\p{L}\p{N}]+/u', '', $text);

        return mb_strtolower($text, 'UTF-8');
    }

    public static function toPersianDigits(string|int $value): string
    {
        return strtr((string) $value, self::PERSIAN_DIGITS);
    }
}
