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
use Novera\BuilderPro\License\ProKeyRing;
use Novera\BuilderPro\License\ProLicenseEnforcer;
use Novera\BuilderPro\ProPluginHooks;
use Novera\LicenseGuard\LicenseGuard;
use Throwable;

final class BuilderProServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(DisplayConditionEvaluator::class);
        $this->app->singleton(BindingResolver::class);
        $this->app->singleton(ProPluginHooks::class);
    }

    public function boot(
        BlockRegistry $blocks,
        ExtensionRegistry $extensions,
        HookBusInterface $hooks,
        ProPluginHooks $proHooks,
    ): void {
        if (! $this->isProLicensed()) {
            return;
        }

        $extensions->registerExtension(
            'editor_bundles',
            'novera.builder-pro.editor',
            asset('plugins/novera/builder-pro/editor.js'),
            source: 'novera/builder-pro',
        );

        foreach ([
            ['pro.posts_grid', 'شبکه نوشته‌های پویا (Pro)'],
            ['pro.slider', 'اسلایدر حرفه‌ای (Pro)'],
            ['pro.pricing_table', 'جدول تعرفه‌ها (Pro)'],
            ['pro.testimonial', 'نظرات مشتریان (Pro)'],
            ['pro.form', 'فرم‌ساز پیشرفته (Pro)'],
            ['pro.countdown', 'شمارش معکوس (Pro)'],
            ['pro.gallery', 'گالری تصاویر پیشرفته (Pro)'],
            ['pro.accordion', 'آکاردئون سوالات متداول (Pro)'],
            ['pro.tabs', 'تب‌های محتوا (Pro)'],
            ['pro.map', 'نقشه تعاملی (Pro)'],
            ['pro.trust_badges', 'نمادهای اعتماد ایرانی (Pro)'],
            ['pro.animated_headline', 'تیتر انیمیشنی (Pro)'],
            ['pro.call_to_action', 'باکس فراخوان اقدام CTA (Pro)'],
            ['pro.price_list', 'لیست قیمت و منو (Pro)'],
            ['pro.table_of_contents', 'فهرست مطالب خودکار (Pro)'],
        ] as [$type, $label]) {
            $definition = new BlockDefinition(
                type: $type,
                label: $label,
                category: 'pro',
                icon: 'sparkles',
                schemaVersion: 1,
                isDynamic: true,
                settingsSchema: [],
                renderer: static fn (array $settings, string $childrenHtml, string $class): string => '',
            );
            $extensions->registerExtension('blocks', $type, $definition, source: 'novera/builder-pro');
            $blocks->register($definition);
        }

        $hooks->addFilter(
            'builder.render.slot',
            static fn (string $html, string $slotId, array $slotMeta, array $context): string => $proHooks->renderDynamicSlot($html, $slotId, $slotMeta, $context),
            priority: 10,
            source: 'novera/builder-pro',
        );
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
