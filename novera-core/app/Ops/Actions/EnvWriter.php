<?php

declare(strict_types=1);

namespace App\Ops\Actions;

use InvalidArgumentException;
use RuntimeException;

final class EnvWriter
{
    /**
     * Update or append environment keys safely, matching both active and commented lines.
     *
     * @param  array<string, string|int|float|bool|null>  $values
     */
    public function set(string $envPath, array $values): void
    {
        if (! is_file($envPath)) {
            throw new RuntimeException("Environment file not found: {$envPath}");
        }

        $content = file_get_contents($envPath);
        if ($content === false) {
            throw new RuntimeException("Unable to read environment file: {$envPath}");
        }

        $lines = preg_split("/\r\n|\n|\r/", $content) ?: [];

        foreach ($values as $key => $rawValue) {
            if (! preg_match('/^[A-Z0-9_]+$/', $key)) {
                throw new InvalidArgumentException("Invalid environment key [{$key}].");
            }

            $value = $rawValue === null ? '' : (string) $rawValue;
            if (preg_match('/[\r\n]/', $value)) {
                throw new InvalidArgumentException("Environment value for [{$key}] must not contain newlines.");
            }

            $formatted = $this->formatValue($value);
            $newLine = "{$key}={$formatted}";
            $pattern = '/^\s*#?\s*'.preg_quote($key, '/').'=/';
            $replaced = false;

            foreach ($lines as $idx => $line) {
                if (preg_match($pattern, $line) === 1) {
                    $lines[$idx] = $newLine;
                    $replaced = true;
                    break;
                }
            }

            if (! $replaced) {
                $lines[] = $newLine;
            }
        }

        if (file_put_contents($envPath, implode("\n", $lines)."\n") === false) {
            throw new RuntimeException("Unable to write environment file: {$envPath}");
        }
    }

    private function formatValue(string $value): string
    {
        if ($value === '') {
            return '';
        }

        if (preg_match('/[\s#"\'\\\\]/', $value) === 1) {
            $escaped = str_replace(['\\', '"'], ['\\\\', '\\"'], $value);

            return "\"{$escaped}\"";
        }

        return $value;
    }
}
