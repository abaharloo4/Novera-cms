<?php

declare(strict_types=1);

namespace App\SeoSearch\Actions;

use App\SeoSearch\Models\Redirect;
use InvalidArgumentException;

final class RedirectManager
{
    public function create(string $sourcePath, string $targetPath, int $statusCode = 301): Redirect
    {
        $source = $this->normalizePath($sourcePath);
        $target = $this->normalizePath($targetPath);

        if ($source === $target) {
            throw new InvalidArgumentException("Redirect loop detected: [{$source}] cannot point to itself.");
        }

        if ($this->wouldCreateLoop($source, $target)) {
            throw new InvalidArgumentException("Redirect loop detected between [{$source}] and [{$target}].");
        }

        return Redirect::query()->updateOrCreate(
            ['source_path' => $source],
            ['target_path' => $target, 'status_code' => $statusCode, 'is_active' => true],
        );
    }

    public function resolve(string $path): ?Redirect
    {
        $normalized = $this->normalizePath($path);

        $redirect = Redirect::query()
            ->where('source_path', $normalized)
            ->where('is_active', true)
            ->first();

        if ($redirect !== null) {
            $redirect->increment('hits');
        }

        return $redirect;
    }

    private function wouldCreateLoop(string $source, string $target): bool
    {
        $current = $target;
        $visited = [$source => true];

        for ($hop = 0; $hop < 20; $hop++) {
            if (isset($visited[$current])) {
                return true;
            }

            $visited[$current] = true;
            $next = Redirect::query()
                ->where('source_path', $current)
                ->where('is_active', true)
                ->value('target_path');

            if (! is_string($next)) {
                return false;
            }

            $current = $this->normalizePath($next);
        }

        return true;
    }

    private function normalizePath(string $path): string
    {
        $trimmed = trim($path);

        return $trimmed === '/' ? '/' : '/'.trim($trimmed, '/');
    }
}
