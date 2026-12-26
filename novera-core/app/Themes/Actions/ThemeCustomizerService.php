<?php

declare(strict_types=1);

namespace App\Themes\Actions;

use App\Core\Actions\SettingsStore;
use App\Core\Domain\SettingsSchemaBuilder;

/**
 * Manages user-level theme customizer token overrides stored in SettingsStore
 * so switching themes never discards the site's brand identity tokens.
 */
final class ThemeCustomizerService
{
    public const string SCOPE = 'theme_customizer';

    /** @var array<string, array{type: string, label: string, default: string}> */
    public const array SCHEMA = [
        'color.primary' => ['type' => 'string', 'label' => 'رنگ اصلی برند', 'default' => '#6658E8'],
        'color.accent' => ['type' => 'string', 'label' => 'رنگ تاکیدی (Accent)', 'default' => '#C7F36B'],
        'color.surface' => ['type' => 'string', 'label' => 'پس‌زمینه روشن', 'default' => '#F4F6FA'],
        'color.surface_dark' => ['type' => 'string', 'label' => 'پس‌زمینه تاریک', 'default' => '#111521'],
        'font.body' => ['type' => 'string', 'label' => 'فونت متن', 'default' => 'Estedad'],
        'layout.container_width' => ['type' => 'string', 'label' => 'حداکثر عرض کانتینر', 'default' => '1280px'],
    ];

    public function __construct(
        private readonly SettingsStore $store,
    ) {}

    /**
     * @param  array<string, string>  $tokens
     */
    public function saveDraft(array $tokens, ?string $actorId = null): void
    {
        SettingsSchemaBuilder::save($this->store, self::SCOPE, self::SCHEMA, $tokens, 'draft', $actorId);
    }

    /**
     * @return array<string, mixed>
     */
    public function publish(?string $actorId = null): array
    {
        $draft = SettingsSchemaBuilder::load($this->store, self::SCOPE, self::SCHEMA, 'draft', false);
        SettingsSchemaBuilder::save($this->store, self::SCOPE, self::SCHEMA, $draft, 'published', $actorId);

        return $draft;
    }

    /**
     * @return array<string, mixed>
     */
    public function discardDraft(?string $actorId = null): array
    {
        $published = SettingsSchemaBuilder::load($this->store, self::SCOPE, self::SCHEMA, 'published', false);
        SettingsSchemaBuilder::save($this->store, self::SCOPE, self::SCHEMA, $published, 'draft', $actorId);

        return $published;
    }

    /**
     * @return array<string, mixed>
     */
    public function publishedTokens(): array
    {
        return SettingsSchemaBuilder::load($this->store, self::SCOPE, self::SCHEMA, 'published', false);
    }
}
