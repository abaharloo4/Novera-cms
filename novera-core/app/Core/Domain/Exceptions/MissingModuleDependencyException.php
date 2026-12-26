<?php

declare(strict_types=1);

namespace App\Core\Domain\Exceptions;

use RuntimeException;

final class MissingModuleDependencyException extends RuntimeException
{
    public static function forDependency(string $moduleId, string $dependencyId): self
    {
        return new self("Module [{$moduleId}] requires missing or disabled dependency [{$dependencyId}].");
    }
}
