<?php

declare(strict_types=1);

namespace App\Plugins\Registries;

use App\Plugins\Domain\PluginManifest;
use RuntimeException;

final class ExtensionRegistry
{
    /** @var array<string, PluginManifest> */
    private array $activePlugins = [];

    /** @var array<string, array<string, mixed>> */
    private array $extensions = [
        'blocks' => [],
        'templates' => [],
        'datasources' => [],
        'routes' => [],
        'providers' => [],
        'admin_nav' => [],
        'admin_resources' => [],
        'editor_bundles' => [],
        'permissions' => [],
        'template_slots' => [],
        'reserved_routes' => [],
    ];

    /** @var array<string, string> */
    private const array CAPABILITY_MAP = [
        'blocks' => 'builder.blocks.register',
        'templates' => 'builder.templates.register',
        'datasources' => 'builder.datasources.register',
        'routes' => 'core.routes.register',
        'providers' => 'core.providers.register',
        'admin_nav' => 'admin.nav.register',
        'admin_resources' => 'admin.resources.register',
        'editor_bundles' => 'builder.editor.extend',
        'permissions' => 'core.permissions.register',
        'template_slots' => 'theme.slots.register',
        'reserved_routes' => 'core.routes.register',
    ];

    public function registerPlugin(PluginManifest $manifest): void
    {
        $this->activePlugins[$manifest->id] = $manifest;
    }

    public function unregisterPlugin(string $pluginId): void
    {
        unset($this->activePlugins[$pluginId]);
    }

    public function registerCoreExtension(string $point, string $key, mixed $definition): void
    {
        if (! isset($this->extensions[$point])) {
            throw new RuntimeException("Unknown extension point [{$point}].");
        }

        $this->extensions[$point][$key] = [
            'source' => 'core',
            'definition' => $definition,
        ];
    }

    public function registerExtension(string $point, string $key, mixed $definition, string $source): void
    {
        if (! isset($this->extensions[$point])) {
            throw new RuntimeException("Unknown extension point [{$point}].");
        }

        if ($source === '' || $source === 'core') {
            throw new RuntimeException("Plugin source [{$source}] is reserved or invalid; use registerCoreExtension() for core.");
        }

        $manifest = $this->activePlugins[$source] ?? null;
        $requiredCapability = self::CAPABILITY_MAP[$point];

        if ($manifest === null || ! $manifest->hasCapability($requiredCapability)) {
            throw new RuntimeException(
                "Plugin [{$source}] lacks required capability [{$requiredCapability}] for [{$point}].",
            );
        }

        $this->extensions[$point][$key] = [
            'source' => $source,
            'definition' => $definition,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function all(string $point): array
    {
        return $this->extensions[$point] ?? [];
    }

    public function get(string $point, string $key): mixed
    {
        return $this->extensions[$point][$key]['definition'] ?? null;
    }

    /**
     * @return list<string>
     */
    public function reservedRoutePrefixes(): array
    {
        $prefixes = ['admin', 'livewire', 'filament', 'api', 'up', 'account'];
        foreach ($this->all('reserved_routes') as $entry) {
            $def = is_array($entry) ? ($entry['definition'] ?? null) : null;
            if (is_string($def) && preg_match('/^[a-z0-9\-]+$/', $def) === 1) {
                $prefixes[] = $def;
            } elseif (is_array($def)) {
                foreach ($def as $item) {
                    if (is_string($item) && preg_match('/^[a-z0-9\-]+$/', $item) === 1) {
                        $prefixes[] = $item;
                    }
                }
            }
        }

        return array_values(array_unique($prefixes));
    }

    /**
     * @return list<class-string>
     */
    public function pluginAdminResources(): array
    {
        /** @var list<class-string> $resources */
        $resources = [];
        foreach ($this->all('admin_resources') as $entry) {
            $def = is_array($entry) ? ($entry['definition'] ?? null) : null;
            if (is_string($def) && class_exists($def)) {
                $resources[] = $def;
            }
        }

        return $resources;
    }
}
