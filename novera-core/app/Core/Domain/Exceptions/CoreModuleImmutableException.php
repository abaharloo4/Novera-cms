<?php

declare(strict_types=1);

namespace App\Core\Domain\Exceptions;

use RuntimeException;

final class CoreModuleImmutableException extends RuntimeException
{
    public static function cannotDisable(string $moduleId): self
    {
        return new self("Core module [{$moduleId}] cannot be disabled.");
    }
}
