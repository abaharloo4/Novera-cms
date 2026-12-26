<?php

declare(strict_types=1);

namespace App\Localization\Domain;

/**
 * TOTP (Time-based One-Time Password) per RFC 6238.
 *
 * Implemented without external dependencies using PHP's built-in hash_hmac.
 */
final class Totp
{
    private const int INTERVAL = 30;

    private const int DIGITS = 6;

    /**
     * Generate a random base32 secret key.
     */
    public static function generateSecret(): string
    {
        $bytes = random_bytes(10);

        return self::base32Encode($bytes);
    }

    /**
     * Compute the current TOTP code for a secret.
     */
    public static function generateCode(string $secret, ?int $now = null): string
    {
        $time = $now ?? time();
        $counter = intdiv($time, self::INTERVAL);
        $decodedSecret = self::base32Decode($secret);

        $hash = hash_hmac('sha1', self::intToBytes($counter), $decodedSecret, true);

        // Dynamic truncation (RFC 4226)
        $offset = ord($hash[strlen($hash) - 1]) & 0x0F;
        $binary = substr($hash, $offset, 4);
        $binary = unpack('N', $binary)[1] & 0x7FFFFFFF;

        $code = str_pad((string) ($binary % 10 ** self::DIGITS), self::DIGITS, '0', STR_PAD_LEFT);

        return $code;
    }

    /**
     * Verify a TOTP code with a small window for clock drift.
     */
    public static function verify(string $secret, string $code, int $window = 1): bool
    {
        $now = time();

        for ($i = -$window; $i <= $window; $i++) {
            if (hash_equals(self::generateCode($secret, $now + ($i * self::INTERVAL)), $code)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Generate a provisioning URI for authenticator apps (Google Authenticator, etc.).
     */
    public static function provisioningUri(string $secret, string $email, string $issuer = 'Novera CMS'): string
    {
        $encodedIssuer = urlencode($issuer);
        $encodedEmail = urlencode($email);

        return "otpauth://totp/{$encodedIssuer}:{$encodedEmail}?secret={$secret}&issuer={$encodedIssuer}";
    }

    private static function base32Encode(string $data): string
    {
        $base32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $bits = '';
        $result = '';

        foreach (str_split($data) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }

        $bits = str_pad($bits, (int) ceil(strlen($bits) / 5) * 5, '0', STR_PAD_RIGHT);

        foreach (str_split($bits, 5) as $chunk) {
            $result .= $base32[bindec($chunk)];
        }

        return $result;
    }

    private static function base32Decode(string $base32): string
    {
        $base32 = strtoupper($base32);
        $lookup = [];
        $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        for ($i = 0; $i < strlen($chars); $i++) {
            $lookup[$chars[$i]] = $i;
        }

        $bits = '';
        foreach (str_split($base32) as $char) {
            $bits .= str_pad(decbin($lookup[$char] ?? 0), 5, '0', STR_PAD_LEFT);
        }

        $bits = rtrim($bits, '0');
        $bits = str_pad($bits, (int) ceil(strlen($bits) / 8) * 8, '0', STR_PAD_RIGHT);

        $result = '';
        foreach (str_split($bits, 8) as $chunk) {
            $result .= chr(bindec($chunk));
        }

        return $result;
    }

    private static function intToBytes(int $int): string
    {
        $hex = dechex($int);
        $hex = str_pad($hex, 16, '0', STR_PAD_LEFT);

        return hex2bin($hex);
    }
}
