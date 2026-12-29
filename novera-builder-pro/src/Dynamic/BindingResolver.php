<?php

declare(strict_types=1);

namespace Novera\BuilderPro\Dynamic;

use InvalidArgumentException;

final class BindingResolver
{
    /** @var array<string, callable(array<string, mixed>): mixed> */
    private array $sources = [];

    /**
     * Register a whitelisted data path (e.g. "entry.title", "site.name", "user.name").
     *
     * @param  callable(array<string, mixed>): mixed  $resolver
     */
    public function registerPath(string $path, callable $resolver): void
    {
        if (preg_match('/^[a-z0-9_]+\.[a-z0-9_\.]+$/', $path) !== 1) {
            throw new InvalidArgumentException("Invalid data source path [{$path}].");
        }

        $this->sources[$path] = $resolver;
    }

    /**
     * Resolve {"$bind": "entry.title", "fallback": "...", "prefix": "...", "suffix": "..."}
     * with strict context-aware escaping so stored XSS via dynamic bindings is impossible.
     *
     * @param  array<string, mixed>  $binding
     * @param  array<string, mixed>  $context
     */
    public function resolve(array $binding, array $context, string $escapeContext = 'html'): string
    {
        $path = is_string($binding['$bind'] ?? null) ? $binding['$bind'] : '';
        $fallback = is_scalar($binding['fallback'] ?? null) ? (string) $binding['fallback'] : '';

        if ($path === '' || ! isset($this->sources[$path])) {
            return $this->escape($fallback, $escapeContext);
        }

        $raw = ($this->sources[$path])($context);
        $value = ($raw !== null && $raw !== '' && is_scalar($raw)) ? (string) $raw : $fallback;

        $dateFormat = is_string($binding['date_format'] ?? null) ? trim($binding['date_format']) : '';
        if ($dateFormat !== '' && $value !== '') {
            try {
                $dt = is_numeric($value)
                    ? (new \DateTimeImmutable)->setTimestamp((int) $value)
                    : new \DateTimeImmutable($value);
                $value = $dt->format($dateFormat);
            } catch (\Throwable) {
                // Keep raw value when not parseable as a date
            }
        }

        $prefix = is_string($binding['before'] ?? null)
            ? $binding['before']
            : (is_string($binding['prefix'] ?? null) ? $binding['prefix'] : '');
        $suffix = is_string($binding['after'] ?? null)
            ? $binding['after']
            : (is_string($binding['suffix'] ?? null) ? $binding['suffix'] : '');

        return $this->escape($prefix.$value.$suffix, $escapeContext);
    }

    private function escape(string $value, string $context): string
    {
        return match ($context) {
            'url' => preg_match('/^(https?:|mailto:|tel:|\/|#)/i', trim($value)) === 1
                ? htmlspecialchars(trim($value), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                : '#',
            default => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
        };
    }
}
