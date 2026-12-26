<?php

declare(strict_types=1);

namespace App\Localization\Domain;

final class IranianValidators
{
    public static function normalizeMobile(string $input): ?string
    {
        $normalized = PersianNormalizer::normalize($input);
        $digits = (string) preg_replace('/[^\d+]/', '', $normalized);

        if (str_starts_with($digits, '+98')) {
            $digits = '0'.substr($digits, 3);
        } elseif (str_starts_with($digits, '0098')) {
            $digits = '0'.substr($digits, 4);
        } elseif (str_starts_with($digits, '98') && strlen($digits) === 12) {
            $digits = '0'.substr($digits, 2);
        } elseif (str_starts_with($digits, '9') && strlen($digits) === 10) {
            $digits = '0'.$digits;
        }

        return preg_match('/^09\d{9}$/', $digits) === 1 ? $digits : null;
    }

    public static function isValidNationalId(string $input): bool
    {
        $digits = (string) preg_replace('/\D/', '', PersianNormalizer::normalize($input));

        if (! preg_match('/^\d{10}$/', $digits) || preg_match('/^(\d)\1{9}$/', $digits) === 1) {
            return false;
        }

        $sum = 0;
        for ($i = 0; $i < 9; $i++) {
            $sum += ((int) $digits[$i]) * (10 - $i);
        }

        $remainder = $sum % 11;
        $check = (int) $digits[9];

        return $remainder < 2 ? $check === $remainder : $check === (11 - $remainder);
    }

    public static function isValidPostalCode(string $input): bool
    {
        $digits = (string) preg_replace('/\D/', '', PersianNormalizer::normalize($input));

        if (! preg_match('/^[13-9]{5}\d{5}$/', $digits)) {
            return false;
        }

        return preg_match('/^(\d)\1{9}$/', $digits) !== 1;
    }

    public static function isValidSheba(string $input): bool
    {
        $clean = strtoupper((string) preg_replace('/[\s\-]/', '', PersianNormalizer::normalize($input)));

        if (! preg_match('/^IR\d{24}$/', $clean)) {
            return false;
        }

        $rearranged = substr($clean, 4).'1827'.substr($clean, 2, 2);

        $mod = 0;
        for ($i = 0, $len = strlen($rearranged); $i < $len; $i++) {
            $mod = ($mod * 10 + (int) $rearranged[$i]) % 97;
        }

        return $mod === 1;
    }
}
