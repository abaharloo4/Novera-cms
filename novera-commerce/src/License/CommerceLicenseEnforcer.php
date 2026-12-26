<?php

declare(strict_types=1);

namespace Novera\Commerce\License;

use Novera\LicenseGuard\LicenseGuard;
use Novera\LicenseGuard\LicenseStatus;
use RuntimeException;

final class CommerceLicenseEnforcer
{
    private const PRODUCT_ID = 'commerce';

    public function __construct(
        private readonly LicenseGuard $guard,
    ) {}

    public function evaluate(
        string $rawPayloadJson,
        string $signatureB64,
        string $keyId,
        string $currentHost,
        ?int $nowTimestamp = null,
    ): LicenseStatus {
        return $this->guard->verify(
            rawPayloadJson: $rawPayloadJson,
            signatureBase64: $signatureB64,
            keyId: $keyId,
            requiredProductId: self::PRODUCT_ID,
            currentHost: $currentHost,
            nowTimestamp: $nowTimestamp,
        );
    }

    public function assertActive(
        string $rawPayloadJson,
        string $signatureB64,
        string $keyId,
        string $currentHost,
        ?int $nowTimestamp = null,
    ): void {
        $status = $this->evaluate($rawPayloadJson, $signatureB64, $keyId, $currentHost, $nowTimestamp);

        if (! $status->allowsProEditing()) {
            throw new RuntimeException("Novera Commerce license is not active [{$status->value}].");
        }
    }
}
