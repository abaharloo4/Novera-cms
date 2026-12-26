<?php

declare(strict_types=1);

namespace App\Api\Domain;

use InvalidArgumentException;

final class SsrfGuard
{
    public static function assertSafeUrl(string $url, bool $allowHttpInLocal = false): void
    {
        $parts = parse_url(trim($url));

        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])) {
            throw new InvalidArgumentException('Invalid outbound URL.');
        }

        $scheme = strtolower($parts['scheme']);
        $allowedSchemes = $allowHttpInLocal ? ['https', 'http'] : ['https'];

        if (! in_array($scheme, $allowedSchemes, true)) {
            throw new InvalidArgumentException("URL scheme [{$scheme}] is not permitted.");
        }

        $host = strtolower(trim($parts['host'], '[]'));

        if (
            $host === 'localhost'
            || str_ends_with($host, '.localhost')
            || str_ends_with($host, '.internal')
            || str_ends_with($host, '.local')
        ) {
            throw new InvalidArgumentException("Outbound requests to host [{$host}] are blocked (SSRF protection).");
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            self::assertPublicIp($host);

            return;
        }

        $ips = self::resolveHostIps($host);
        if ($ips === []) {
            throw new InvalidArgumentException("Unable to resolve host [{$host}] (SSRF protection).");
        }

        foreach ($ips as $ip) {
            self::assertPublicIp($ip);
        }
    }

    /**
     * @return list<string>
     */
    private static function resolveHostIps(string $host): array
    {
        $ips = [];

        $records = @dns_get_record($host, DNS_A | DNS_AAAA);
        if (is_array($records)) {
            foreach ($records as $record) {
                if (is_string($record['ip'] ?? null)) {
                    $ips[] = $record['ip'];
                } elseif (is_string($record['ipv6'] ?? null)) {
                    $ips[] = $record['ipv6'];
                }
            }
        }

        if ($ips === []) {
            $v4 = gethostbynamel($host);
            if (is_array($v4)) {
                $ips = $v4;
            }
        }

        return array_values(array_unique($ips));
    }

    private static function assertPublicIp(string $ip): void
    {
        $isPublic = filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE,
        );

        if ($isPublic === false) {
            throw new InvalidArgumentException("Outbound requests to private/reserved IP [{$ip}] are blocked (SSRF protection).");
        }
    }
}
