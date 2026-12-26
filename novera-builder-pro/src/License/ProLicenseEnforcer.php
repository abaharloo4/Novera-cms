<?php

declare(strict_types=1);

namespace Novera\BuilderPro\License;

use Novera\LicenseGuard\LicenseGuard;
use Novera\LicenseGuard\LicenseStatus;
use RuntimeException;

/**
 * Commercial enforcement gate — encoded with ionCube in release builds.
 */
final class ProLicenseEnforcer
{
    private const PRODUCT_ID = 'builder-pro';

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

    public function assertCanEditPro(
        string $rawPayloadJson,
        string $signatureB64,
        string $keyId,
        string $currentHost,
        ?int $nowTimestamp = null,
    ): void {
        $status = $this->evaluate($rawPayloadJson, $signatureB64, $keyId, $currentHost, $nowTimestamp);

        if (! $status->allowsProEditing()) {
            throw new RuntimeException("Novera Builder Pro license is not active for editing [{$status->value}].");
        }
    }
}
