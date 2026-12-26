<?php

declare(strict_types=1);

namespace Novera\BuilderPro\Bootstrap;

use App\Core\Contracts\HookBusInterface;
use App\PageBuilder\Domain\BlockDefinition;
use App\PageBuilder\Domain\BlockRegistry;
use App\Plugins\Models\LicenseTokenCache;
use App\Plugins\Registries\ExtensionRegistry;
use Illuminate\Support\ServiceProvider;
use Novera\BuilderPro\Conditions\DisplayConditionEvaluator;
use Novera\BuilderPro\Dynamic\BindingResolver;
use Novera\BuilderPro\Governance\ClientSafeGuard;
use Novera\BuilderPro\License\ProKeyRing;
use Novera\BuilderPro\License\ProLicenseEnforcer;
use Novera\BuilderPro\ProPluginHooks;
use Novera\BuilderPro\ThemeBuilder\TemplateAssignmentResolver;
use Novera\LicenseGuard\LicenseGuard;
use Throwable;

final class BuilderProServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(DisplayConditionEvaluator::class);
        $this->app->singleton(BindingResolver::class);
        $this->app->singleton(ClientSafeGuard::class);
        $this->app->singleton(TemplateAssignmentResolver::class);
        $this->app->singleton(ProPluginHooks::class);
    }

    public function boot(
        BlockRegistry $blocks,
        ExtensionRegistry $extensions,
        HookBusInterface $hooks,
        ProPluginHooks $proHooks,
    ): void {
        // Non-destructive expiry: always register frontend rendering independently of edit license.
        $hooks->addFilter(
            'builder.render.slot',
            static fn (string $html, string $slotId, array $slotMeta, array $context): string => $proHooks->renderDynamicSlot($html, $slotId, $slotMeta, $context),
            priority: 10,
            source: 'novera/builder-pro',
        );

        // Enforce Client-Safe Mode & locked regions server-side during document saves.
        $hooks->addFilter(
            'builder.document.saving',
            function (array $payload, mixed $document = null, mixed $authorId = null): array {
                if (! is_object($document) || ! property_exists($document, 'active_revision_id')) {
                    return $payload;
                }
                if (($payload['meta']['client_safe'] ?? false) !== true) {
                    return $payload;
                }
                $guard = $this->app->make(ClientSafeGuard::class);
                $revisionClass = 'App\\PageBuilder\\Models\\BuilderRevision';
                if (class_exists($revisionClass) && $document->active_revision_id !== null) {
                    $prev = $revisionClass::query()->find($document->active_revision_id);
                    if ($prev !== null && is_array($prev->json_payload)) {
                        $guard->assertClientSafeMutation($prev->json_payload, $payload);
                    }
                }

                return $payload;
            },
            priority: 10,
            source: 'novera/builder-pro',
        );

        if (! $this->isProLicensed()) {
            return;
        }

        $extensions->registerExtension(
            'templates',
            'novera.builder-pro.theme-builder',
            $this->app->make(TemplateAssignmentResolver::class),
            source: 'novera/builder-pro',
        );

        $extensions->registerExtension(
            'editor_bundles',
            'novera.builder-pro.editor',
            asset('plugins/novera/builder-pro/editor.js'),
            source: 'novera/builder-pro',
        );

        foreach ($this->blockDefinitions() as $spec) {
            $definition = new BlockDefinition(
                type: $spec['type'],
                label: $spec['label'],
                category: 'pro',
                icon: 'sparkles',
                schemaVersion: 1,
                isDynamic: true,
                settingsSchema: $spec['schema'],
                renderer: static fn (array $settings, string $childrenHtml, string $class): string => '',
            );
            $extensions->registerExtension('blocks', $spec['type'], $definition, source: 'novera/builder-pro');
            $blocks->register($definition);
        }
    }

    /**
     * @return list<array{type: string, label: string, schema: array<string, string>}>
     */
    private function blockDefinitions(): array
    {
        return [
            ['type' => 'pro.posts_grid', 'label' => 'شبکه نوشته‌های پویا (Pro)', 'schema' => ['columns' => 'int', 'limit' => 'int', 'post_type' => 'string']],
            ['type' => 'pro.slider', 'label' => 'اسلایدر حرفه‌ای (Pro)', 'schema' => ['slides' => 'text', 'autoplay' => 'bool']],
            ['type' => 'pro.pricing_table', 'label' => 'جدول تعرفه‌ها (Pro)', 'schema' => ['title' => 'string', 'price' => 'string', 'features' => 'text', 'cta_label' => 'string', 'cta_url' => 'url']],
            ['type' => 'pro.testimonial', 'label' => 'نظرات مشتریان (Pro)', 'schema' => ['quote' => 'text', 'author' => 'string', 'role' => 'string']],
            ['type' => 'pro.form', 'label' => 'فرم‌ساز پیشرفته (Pro)', 'schema' => ['action' => 'url', 'submit_label' => 'string', 'fields' => 'text']],
            ['type' => 'pro.countdown', 'label' => 'شمارش معکوس (Pro)', 'schema' => ['target_date' => 'string', 'label' => 'string']],
            ['type' => 'pro.gallery', 'label' => 'گالری تصاویر پیشرفته (Pro)', 'schema' => ['images' => 'text', 'columns' => 'int']],
            ['type' => 'pro.accordion', 'label' => 'آکاردئون سوالات متداول (Pro)', 'schema' => ['items' => 'text']],
            ['type' => 'pro.tabs', 'label' => 'تب‌های محتوا (Pro)', 'schema' => ['items' => 'text']],
            ['type' => 'pro.map', 'label' => 'نقشه تعاملی (Pro)', 'schema' => ['lat' => 'string', 'lng' => 'string', 'zoom' => 'int']],
            ['type' => 'pro.trust_badges', 'label' => 'نمادهای اعتماد ایرانی (Pro)', 'schema' => ['badges' => 'text']],
            ['type' => 'pro.animated_headline', 'label' => 'تیتر انیمیشنی (Pro)', 'schema' => ['prefix' => 'string', 'highlight' => 'string', 'suffix' => 'string']],
            ['type' => 'pro.call_to_action', 'label' => 'باکس فراخوان اقدام CTA (Pro)', 'schema' => ['title' => 'string', 'description' => 'text', 'button_label' => 'string', 'button_url' => 'url']],
            ['type' => 'pro.price_list', 'label' => 'لیست قیمت و منو (Pro)', 'schema' => ['items' => 'text']],
            ['type' => 'pro.table_of_contents', 'label' => 'فهرست مطالب خودکار (Pro)', 'schema' => ['title' => 'string', 'levels' => 'string']],
        ];
    }

    private function isProLicensed(): bool
    {
        try {
            $token = LicenseTokenCache::query()->where('product_id', 'builder-pro')->first();
            if ($token === null) {
                return false;
            }

            $enforcer = new ProLicenseEnforcer(new LicenseGuard(ProKeyRing::keys()));
            $enforcer->assertCanEditPro(
                rawPayloadJson: $token->raw_payload_json,
                signatureB64: $token->signature_b64,
                keyId: $token->key_id,
                currentHost: request()->getHost() ?: 'localhost',
            );

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
