<?php

declare(strict_types=1);

namespace App\PageBuilder\Domain;

use Closure;

final readonly class WidgetDefinition
{
    public const string TIER_FREE = 'free';

    public const string TIER_PRO = 'pro';

    /**
     * @param  list<string>  $keywords
     * @param  array<string, array<string, mixed>>  $controls
     * @param  array<string, string>  $parts
     * @param  list<string>  $supports
     * @param  array{css?: list<string>, js?: list<string>}  $assets
     * @param  list<string>  $styles
     */
    public function __construct(
        public string $type,
        public string $label,
        public string $category,
        public string $icon,
        public array $keywords,
        public string $tier,
        public bool $isDynamic,
        public array $controls,
        public array $parts,
        public array $supports,
        public Closure $renderer,
        public array $assets = [],
        public int $version = 1,
        public ?Closure $migrator = null,
        public ?string $elementorType = null,
        public bool $locked = false,
        public array $styles = [],
        public ?string $script = null,
    ) {}

    public static function fromBlockDefinition(BlockDefinition $block): self
    {
        $tier = str_starts_with($block->type, 'pro.') || $block->category === 'pro'
            ? self::TIER_PRO
            : self::TIER_FREE;

        $controls = ControlSchema::normalize($block->settingsSchema);
        $renderer = $block->renderer instanceof Closure
            ? $block->renderer
            : Closure::fromCallable($block->renderer);

        $migrator = null;
        if ($block->migrator !== null) {
            $migrator = $block->migrator instanceof Closure
                ? $block->migrator
                : Closure::fromCallable($block->migrator);
        }

        return new self(
            type: $block->type,
            label: $block->label,
            category: $block->category,
            icon: $block->icon,
            keywords: [],
            tier: $tier,
            isDynamic: $block->isDynamic,
            controls: $controls,
            parts: [],
            supports: $block->type === 'section' || $block->type === 'container' ? ['children'] : [],
            renderer: $renderer,
            assets: [],
            version: $block->schemaVersion,
            migrator: $migrator,
            elementorType: null,
        );
    }

    public function toBlockDefinition(): BlockDefinition
    {
        return new BlockDefinition(
            type: $this->type,
            label: $this->label,
            category: $this->category,
            icon: $this->icon,
            schemaVersion: $this->version,
            isDynamic: $this->isDynamic,
            settingsSchema: $this->controls,
            renderer: $this->renderer,
            migrator: $this->migrator,
        );
    }

    public function withLocked(bool $locked): self
    {
        return new self(
            type: $this->type,
            label: $this->label,
            category: $this->category,
            icon: $this->icon,
            keywords: $this->keywords,
            tier: $this->tier,
            isDynamic: $this->isDynamic,
            controls: $this->controls,
            parts: $this->parts,
            supports: $this->supports,
            renderer: $this->renderer,
            assets: $this->assets,
            version: $this->version,
            migrator: $this->migrator,
            elementorType: $this->elementorType,
            locked: $locked,
            styles: $this->styles,
            script: $this->script,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toEditorMetadata(): array
    {
        return [
            'type' => $this->type,
            'label' => $this->label,
            'category' => $this->category,
            'icon' => $this->icon,
            'keywords' => $this->keywords,
            'tier' => $this->tier,
            'locked' => $this->locked,
            'schema_version' => $this->version,
            'version' => $this->version,
            'is_dynamic' => $this->isDynamic,
            'parts' => $this->parts,
            'supports' => $this->supports,
            'assets' => $this->assets,
            'styles' => $this->styles,
            'script' => $this->script,
            'elementor_type' => $this->elementorType,
            'controls' => $this->controls,
            'settings_schema' => $this->controls,
        ];
    }
}
