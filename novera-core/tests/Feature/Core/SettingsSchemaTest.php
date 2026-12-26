<?php

declare(strict_types=1);

use App\Core\Actions\SettingsStore;
use App\Core\Domain\SettingsSchemaBuilder;
use App\Core\Models\Setting;
use Illuminate\Support\Facades\Crypt;

it('saves and loads schema-driven plugin settings with encrypted secrets masked in UI', function (): void {
    $store = app(SettingsStore::class);
    $schema = [
        'enabled' => ['type' => 'bool', 'label' => 'Enabled', 'default' => false],
        'timeout' => ['type' => 'int', 'label' => 'Timeout', 'default' => 15],
        'api_key' => ['type' => 'secret', 'label' => 'API Key'],
    ];

    SettingsSchemaBuilder::save($store, 'plugin:acme/sms', $schema, [
        'enabled' => true,
        'timeout' => 30,
        'api_key' => 'super-secret-token',
    ], scopeId: 'default', actorId: '1');

    $rawRow = Setting::query()
        ->where('scope', 'plugin:acme/sms')
        ->where('key', 'api_key')
        ->firstOrFail();

    expect($rawRow->is_encrypted)->toBeTrue();
    expect($rawRow->value)->not->toBe('super-secret-token');
    expect(Crypt::decryptString($rawRow->value))->toBe('super-secret-token');

    $masked = SettingsSchemaBuilder::load($store, 'plugin:acme/sms', $schema, maskSecrets: true);
    expect($masked['enabled'])->toBeTrue();
    expect($masked['timeout'])->toBe(30);
    expect($masked['api_key'])->toBe('');

    $unmasked = SettingsSchemaBuilder::load($store, 'plugin:acme/sms', $schema, maskSecrets: false);
    expect($unmasked['api_key'])->toBe('super-secret-token');

    // Empty secret field on re-save must not overwrite existing secret
    SettingsSchemaBuilder::save($store, 'plugin:acme/sms', $schema, ['api_key' => '']);
    expect($store->get('plugin:acme/sms', 'api_key', scopeId: 'default'))->toBe('super-secret-token');

    $fields = SettingsSchemaBuilder::toFilamentFields($schema);
    expect($fields)->toHaveCount(3);
});
