<?php

declare(strict_types=1);

namespace App\Plugins\Domain;

use InvalidArgumentException;

final readonly class PluginManifest
{
    /**
     * @param  list<string>  $dependencies
     * @param  list<string>  $capabilities
     * @param  list<string>  $editorBundles
     * @param  array<string, string>  $autoloadPsr4
     * @param  list<string>  $providers
     */
    public function __construct(
        public string $id,
        public string $name,
        public string $version,
        public string $coreCompat = '>=0.1.0',
        public array $dependencies = [],
        public array $capabilities = [],
        public array $editorBundles = [],
        public bool $requiresIoncube = false,
        public ?string $licenseProductId = null,
        public array $autoloadPsr4 = [],
        public array $providers = [],
    ) {
        if (preg_match('/^[a-z0-9\-]+\/[a-z0-9\-]+$/', $id) !== 1) {
            throw new InvalidArgumentException("Plugin ID [{$id}] must follow vendor/name lowercase format.");
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        /** @var list<string> $deps */
        $deps = is_array($data['dependencies'] ?? null) ? array_values($data['dependencies']) : [];
        /** @var list<string> $caps */
        $caps = is_array($data['capabilities'] ?? null) ? array_values($data['capabilities']) : [];
        /** @var list<string> $bundles */
        $bundles = is_array($data['editor_bundles'] ?? null) ? array_values($data['editor_bundles']) : [];
        /** @var array<string, string> $psr4 */
        $psr4 = is_array($data['autoload']['psr-4'] ?? null) ? $data['autoload']['psr-4'] : [];
        /** @var list<string> $providers */
        $providers = is_array($data['providers'] ?? null) ? array_values($data['providers']) : [];

        return new self(
            id: is_string($data['id'] ?? null) ? $data['id'] : '',
            name: is_string($data['name'] ?? null) ? $data['name'] : '',
            version: is_string($data['version'] ?? null) ? $data['version'] : '0.1.0',
            coreCompat: is_string($data['core_compat'] ?? null) ? $data['core_compat'] : '>=0.1.0',
            dependencies: $deps,
            capabilities: $caps,
            editorBundles: $bundles,
            requiresIoncube: (bool) ($data['requires_ioncube'] ?? false),
            licenseProductId: is_string($data['license_product_id'] ?? null) ? $data['license_product_id'] : null,
            autoloadPsr4: $psr4,
            providers: $providers,
        );
    }

    public function hasCapability(string $capability): bool
    {
        return in_array($capability, $this->capabilities, true);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'version' => $this->version,
            'core_compat' => $this->coreCompat,
            'dependencies' => $this->dependencies,
            'capabilities' => $this->capabilities,
            'editor_bundles' => $this->editorBundles,
            'requires_ioncube' => $this->requiresIoncube,
            'license_product_id' => $this->licenseProductId,
            'autoload' => ['psr-4' => $this->autoloadPsr4],
            'providers' => $this->providers,
        ];
    }
}
