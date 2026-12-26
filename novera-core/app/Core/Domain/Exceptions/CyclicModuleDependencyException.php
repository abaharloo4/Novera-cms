<?php

declare(strict_types=1);

namespace App\Core\Domain\Exceptions;

use RuntimeException;

final class CyclicModuleDependencyException extends RuntimeException
{
    /**
     * @param  list<string>  $cycle
     */
    public static function forCycle(array $cycle): self
    {
        return new self('Cyclic module dependency detected: '.implode(' -> ', $cycle));
    }
}
