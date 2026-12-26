<?php

declare(strict_types=1);

namespace App\Core\Domain;

use App\Core\Actions\SettingsStore;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

/**
 * Converts a declarative settings schema (core or plugin) into Filament fields
 * and persists values through SettingsStore with encrypted/masked secrets.
 */
final class SettingsSchemaBuilder
{
    /**
     * @param  array<string, array{type: string, label?: string, default?: mixed, required?: bool, options?: array<string, string>, help?: string}>  $schema
     * @return list<Field>
     */
    public static function toFilamentFields(array $schema): array
    {
        $fields = [];

        foreach ($schema as $key => $meta) {
            $type = $meta['type'];
            $label = $meta['label'] ?? $key;
            $required = (bool) ($meta['required'] ?? false);

            $field = match ($type) {
                'bool' => Toggle::make($key)->label($label),
                'int' => TextInput::make($key)->label($label)->numeric()->integer(),
                'select' => Select::make($key)->label($label)->options($meta['options'] ?? []),
                'json' => Textarea::make($key)->label($label)->rows(4),
                'secret' => TextInput::make($key)
                    ->label($label)
                    ->password()
                    ->revealable(false)
                    ->placeholder('••••••••')
                    ->dehydrated(static fn (mixed $state): bool => is_string($state) && $state !== ''),
                default => TextInput::make($key)->label($label),
            };

            if ($required && $type !== 'secret') {
                $field->required();
            }

            if (isset($meta['help'])) {
                $field->helperText($meta['help']);
            }

            if (array_key_exists('default', $meta) && $type !== 'secret') {
                $field->default($meta['default']);
            }

            $fields[] = $field;
        }

        return $fields;
    }

    /**
     * @param  array<string, array{type: string, default?: mixed}>  $schema
     * @param  array<string, mixed>  $values
     */
    public static function save(
        SettingsStore $store,
        string $scope,
        array $schema,
        array $values,
        string $scopeId = 'default',
        ?string $actorId = null,
    ): void {
        foreach ($schema as $key => $meta) {
            if (! array_key_exists($key, $values)) {
                continue;
            }

            $type = $meta['type'];
            $value = $values[$key];

            if ($type === 'secret' && (! is_string($value) || $value === '')) {
                continue;
            }

            $storeType = match ($type) {
                'bool', 'int', 'json', 'secret' => $type,
                default => 'string',
            };

            $store->set($scope, $key, $value, $storeType, $scopeId, $actorId);
        }
    }

    /**
     * @param  array<string, array{type: string, default?: mixed}>  $schema
     * @return array<string, mixed>
     */
    public static function load(
        SettingsStore $store,
        string $scope,
        array $schema,
        string $scopeId = 'default',
        bool $maskSecrets = true,
    ): array {
        $data = [];

        foreach ($schema as $key => $meta) {
            $default = $meta['default'] ?? null;
            if ($meta['type'] === 'secret' && $maskSecrets) {
                $data[$key] = '';

                continue;
            }

            $data[$key] = $store->get($scope, $key, $default, $scopeId);
        }

        return $data;
    }
}
