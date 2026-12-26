<?php

declare(strict_types=1);

namespace App\Localization\Domain;

final readonly class LocaleConfig
{
    public function __construct(
        public string $code,
        public string $name,
        public string $direction,
        public bool $isDefault = false,
        public string $urlPrefix = '',
    ) {}

    public function isRtl(): bool
    {
        return $this->direction === 'rtl';
    }
}
