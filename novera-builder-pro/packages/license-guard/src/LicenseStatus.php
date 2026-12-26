<?php

declare(strict_types=1);

namespace Novera\LicenseGuard;

enum LicenseStatus: string
{
    case Valid = 'valid';
    case GracePeriod = 'grace_period';
    case ExpiredReadonly = 'expired_readonly';
    case InvalidTampered = 'invalid_tampered';

    public function allowsProEditing(): bool
    {
        return $this === self::Valid || $this === self::GracePeriod;
    }

    public function allowsPublishedFrontend(): bool
    {
        return true;
    }
}
