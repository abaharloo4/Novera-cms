<?php

declare(strict_types=1);

namespace Novera\BuilderPro\License;

final class ProKeyRing
{
    /**
     * @return array<string, array{key: string, algo: string}>
     */
    public static function keys(): array
    {
        $path = dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'config'.DIRECTORY_SEPARATOR.'public_keys.php';
        if (! is_file($path)) {
            return [];
        }

        /** @var mixed $loaded */
        $loaded = require $path;

        return is_array($loaded) ? $loaded : [];
    }
}
