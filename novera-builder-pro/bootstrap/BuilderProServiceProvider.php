<?php

declare(strict_types=1);

namespace Novera\BuilderPro\Bootstrap;

use App\Core\Contracts\HookBusInterface;
use App\PageBuilder\Domain\BlockRegistry;
use App\PageBuilder\Domain\ControlSchema;
use App\PageBuilder\Domain\WidgetDefinition;
use App\Plugins\Models\LicenseTokenCache;
use App\Plugins\Registries\ExtensionRegistry;
use Illuminate\Support\ServiceProvider;
use Novera\BuilderPro\Conditions\DisplayConditionEvaluator;
use Novera\BuilderPro\Dynamic\BindingResolver;
use Novera\BuilderPro\Governance\ClientSafeGuard;
use Novera\BuilderPro\License\ProKeyRing;
use Novera\BuilderPro\License\ProLicenseEnforcer;
use Novera\BuilderPro\ProExtraWidgets;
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
        $hooks->addFilter(
            'builder.render.slot',
            static fn (string $html, string $slotId, array $slotMeta, array $context): string => $proHooks->renderDynamicSlot($html, $slotId, $slotMeta, $context),
            priority: 10,
            source: 'novera/builder-pro',
        );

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

        foreach ($this->widgetDefinitions() as $widget) {
            $extensions->registerExtension('blocks', $widget->type, $widget->toBlockDefinition(), source: 'novera/builder-pro');
            $blocks->registerWidget($widget);
        }
    }

    /**
     * @return list<WidgetDefinition>
     */
    public function widgetDefinitions(): array
    {
        $noop = static fn (array $settings, string $childrenHtml, string $class): string => '';

        return [
            new WidgetDefinition(
                type: 'pro.posts_grid',
                label: 'شبکه نوشته‌های پویا (Pro)',
                category: 'pro',
                icon: 'layout-grid',
                keywords: ['posts', 'grid', 'blog', 'نوشته‌ها'],
                tier: WidgetDefinition::TIER_PRO,
                isDynamic: true,
                controls: ControlSchema::normalize([
                    'columns' => ['type' => 'number', 'tab' => 'content', 'section' => 'چیدمان', 'label' => 'تعداد ستون', 'default' => 3, 'min' => 1, 'max' => 6, 'responsive' => true],
                    'limit' => ['type' => 'number', 'tab' => 'content', 'section' => 'کوئری', 'label' => 'تعداد نمایش', 'default' => 6, 'min' => 1, 'max' => 100],
                    'post_type' => ['type' => 'select', 'tab' => 'content', 'section' => 'کوئری', 'label' => 'نوع محتوا', 'default' => 'post', 'options' => [['label' => 'نوشته', 'value' => 'post'], ['label' => 'برگه', 'value' => 'page']]],
                ]),
                parts: ['grid' => '.nb-pro-posts-grid', 'card' => '.nb-pro-card'],
                supports: ['dynamic'],
                renderer: $noop,
                elementorType: 'posts',
            ),
            new WidgetDefinition(
                type: 'pro.slider',
                label: 'اسلایدر حرفه‌ای (Pro)',
                category: 'pro',
                icon: 'gallery-horizontal',
                keywords: ['slider', 'slides', 'carousel', 'اسلایدر'],
                tier: WidgetDefinition::TIER_PRO,
                isDynamic: true,
                controls: ControlSchema::normalize([
                    'slides' => ['type' => 'textarea', 'tab' => 'content', 'section' => 'اسلایدها', 'label' => 'اسلایدها (عنوان|توضیح در هر خط)', 'default' => ''],
                    'autoplay' => ['type' => 'toggle', 'tab' => 'content', 'section' => 'تنظیمات پخش', 'label' => 'پخش خودکار', 'default' => false],
                ]),
                parts: ['wrapper' => '.nb-pro-slider', 'slide' => '.nb-pro-slide'],
                supports: ['dynamic'],
                renderer: $noop,
                elementorType: 'slides',
            ),
            new WidgetDefinition(
                type: 'pro.pricing_table',
                label: 'جدول تعرفه‌ها (Pro)',
                category: 'pro',
                icon: 'credit-card',
                keywords: ['pricing', 'table', 'تعرفه', 'قیمت'],
                tier: WidgetDefinition::TIER_PRO,
                isDynamic: true,
                controls: ControlSchema::normalize([
                    'title' => ['type' => 'text', 'tab' => 'content', 'section' => 'سربرگ', 'label' => 'عنوان پلن', 'default' => 'پلن حرفه‌ای', 'dynamic' => true],
                    'price' => ['type' => 'text', 'tab' => 'content', 'section' => 'قیمت', 'label' => 'قیمت', 'default' => ''],
                    'features' => ['type' => 'textarea', 'tab' => 'content', 'section' => 'ویژگی‌ها', 'label' => 'ویژگی‌ها (هر خط یک مورد)', 'default' => ''],
                    'cta_label' => ['type' => 'text', 'tab' => 'content', 'section' => 'دکمه اقدام', 'label' => 'متن دکمه', 'default' => 'انتخاب پلن'],
                    'cta_url' => ['type' => 'url', 'tab' => 'content', 'section' => 'دکمه اقدام', 'label' => 'لینک دکمه', 'default' => '#'],
                ]),
                parts: ['wrapper' => '.nb-pro-pricing', 'price' => '.nb-pro-pricing-price', 'features' => '.nb-pro-pricing-features', 'cta' => '.nb-pro-pricing-cta'],
                supports: ['dynamic', 'link'],
                renderer: $noop,
                elementorType: 'price-table',
            ),
            new WidgetDefinition(
                type: 'pro.testimonial',
                label: 'نظرات مشتریان (Pro)',
                category: 'pro',
                icon: 'quote',
                keywords: ['testimonial', 'review', 'نظر'],
                tier: WidgetDefinition::TIER_PRO,
                isDynamic: true,
                controls: ControlSchema::normalize([
                    'quote' => ['type' => 'textarea', 'tab' => 'content', 'section' => 'محتوا', 'label' => 'متن نظر', 'default' => ''],
                    'author' => ['type' => 'text', 'tab' => 'content', 'section' => 'نویسنده', 'label' => 'نام', 'default' => ''],
                    'role' => ['type' => 'text', 'tab' => 'content', 'section' => 'نویسنده', 'label' => 'سمت', 'default' => ''],
                ]),
                parts: ['wrapper' => '.nb-pro-testimonial', 'role' => '.nb-pro-testimonial-role'],
                supports: ['dynamic'],
                renderer: $noop,
                elementorType: 'testimonial-carousel',
            ),
            new WidgetDefinition(
                type: 'pro.form',
                label: 'فرم‌ساز پیشرفته (Pro)',
                category: 'pro',
                icon: 'inbox',
                keywords: ['form', 'contact', 'فرم'],
                tier: WidgetDefinition::TIER_PRO,
                isDynamic: true,
                controls: ControlSchema::normalize([
                    'title' => ['type' => 'text', 'tab' => 'content', 'section' => 'فرم', 'label' => 'عنوان فرم', 'default' => 'فرم'],
                    'action' => ['type' => 'url', 'tab' => 'content', 'section' => 'ارسال', 'label' => 'آدرس ارسال', 'default' => '/forms/submit'],
                    'submit_label' => ['type' => 'text', 'tab' => 'content', 'section' => 'ارسال', 'label' => 'متن دکمه ارسال', 'default' => 'ارسال'],
                    'fields' => ['type' => 'textarea', 'tab' => 'content', 'section' => 'فیلدها', 'label' => 'تعریف فیلدها', 'default' => ''],
                ]),
                parts: ['form' => '.nb-pro-form'],
                supports: ['dynamic'],
                renderer: $noop,
                elementorType: 'form',
            ),
            new WidgetDefinition(
                type: 'pro.countdown',
                label: 'شمارش معکوس (Pro)',
                category: 'pro',
                icon: 'timer',
                keywords: ['countdown', 'timer', 'شمارش معکوس'],
                tier: WidgetDefinition::TIER_PRO,
                isDynamic: true,
                controls: ControlSchema::normalize([
                    'target_date' => ['type' => 'date_time', 'tab' => 'content', 'section' => 'زمان‌بندی', 'label' => 'تاریخ هدف', 'default' => ''],
                    'label' => ['type' => 'text', 'tab' => 'content', 'section' => 'محتوا', 'label' => 'عنوان', 'default' => ''],
                ]),
                parts: ['wrapper' => '.nb-pro-countdown', 'display' => '.nb-pro-countdown-display'],
                supports: ['dynamic'],
                renderer: $noop,
                elementorType: 'countdown',
            ),
            new WidgetDefinition(
                type: 'pro.gallery',
                label: 'گالری تصاویر پیشرفته (Pro)',
                category: 'pro',
                icon: 'images',
                keywords: ['gallery', 'masonry', 'گالری'],
                tier: WidgetDefinition::TIER_PRO,
                isDynamic: true,
                controls: ControlSchema::normalize([
                    'images' => ['type' => 'gallery', 'tab' => 'content', 'section' => 'تصاویر', 'label' => 'تصاویر', 'default' => ''],
                    'columns' => ['type' => 'number', 'tab' => 'content', 'section' => 'چیدمان', 'label' => 'تعداد ستون', 'default' => 3, 'min' => 1, 'max' => 6, 'responsive' => true],
                ]),
                parts: ['wrapper' => '.nb-pro-gallery', 'image' => '.nb-pro-gallery-img'],
                supports: [],
                renderer: $noop,
                elementorType: 'gallery',
            ),
            new WidgetDefinition(
                type: 'pro.accordion',
                label: 'آکاردئون سوالات متداول (Pro)',
                category: 'pro',
                icon: 'chevrons-down',
                keywords: ['accordion', 'faq', 'آکاردئون'],
                tier: WidgetDefinition::TIER_PRO,
                isDynamic: true,
                controls: ControlSchema::normalize([
                    'items' => ['type' => 'textarea', 'tab' => 'content', 'section' => 'آیتم‌ها', 'label' => 'سوال|پاسخ (هر خط یک مورد)', 'default' => ''],
                ]),
                parts: ['wrapper' => '.nb-pro-accordion', 'item' => '.nb-pro-accordion-item'],
                supports: ['children'],
                renderer: $noop,
                elementorType: 'nested-accordion',
            ),
            new WidgetDefinition(
                type: 'pro.tabs',
                label: 'تب‌های محتوا (Pro)',
                category: 'pro',
                icon: 'folder-kanban',
                keywords: ['tabs', 'تب'],
                tier: WidgetDefinition::TIER_PRO,
                isDynamic: true,
                controls: ControlSchema::normalize([
                    'items' => ['type' => 'textarea', 'tab' => 'content', 'section' => 'تب‌ها', 'label' => 'عنوان|محتوا (هر خط یک مورد)', 'default' => ''],
                ]),
                parts: ['wrapper' => '.nb-pro-tabs', 'list' => '.nb-pro-tabs-list'],
                supports: ['children'],
                renderer: $noop,
                elementorType: 'nested-tabs',
            ),
            new WidgetDefinition(
                type: 'pro.map',
                label: 'نقشه تعاملی (Pro)',
                category: 'pro',
                icon: 'map-pin',
                keywords: ['map', 'location', 'نقشه'],
                tier: WidgetDefinition::TIER_PRO,
                isDynamic: true,
                controls: ControlSchema::normalize([
                    'address' => ['type' => 'text', 'tab' => 'content', 'section' => 'موقعیت', 'label' => 'آدرس', 'default' => ''],
                    'lat' => ['type' => 'text', 'tab' => 'content', 'section' => 'موقعیت', 'label' => 'عرض جغرافیایی', 'default' => '35.6892'],
                    'lng' => ['type' => 'text', 'tab' => 'content', 'section' => 'موقعیت', 'label' => 'طول جغرافیایی', 'default' => '51.3890'],
                    'zoom' => ['type' => 'slider', 'tab' => 'content', 'section' => 'نمایش', 'label' => 'بزرگ‌نمایی', 'default' => 15, 'min' => 1, 'max' => 20],
                ]),
                parts: ['wrapper' => '.nb-pro-map'],
                supports: [],
                renderer: $noop,
                elementorType: 'google_maps',
            ),
            new WidgetDefinition(
                type: 'pro.trust_badges',
                label: 'نمادهای اعتماد ایرانی (Pro)',
                category: 'pro',
                icon: 'shield-check',
                keywords: ['trust', 'enamad', 'اینماد', 'ساماندهی'],
                tier: WidgetDefinition::TIER_PRO,
                isDynamic: true,
                controls: ControlSchema::normalize([
                    'enamad_url' => ['type' => 'url', 'tab' => 'content', 'section' => 'نمادها', 'label' => 'لینک اینماد', 'default' => ''],
                    'samandehi_url' => ['type' => 'url', 'tab' => 'content', 'section' => 'نمادها', 'label' => 'لینک ساماندهی', 'default' => ''],
                    'badges' => ['type' => 'textarea', 'tab' => 'content', 'section' => 'نمادها', 'label' => 'سایر نمادها', 'default' => ''],
                ]),
                parts: ['wrapper' => '.nb-pro-trust-badges', 'badge' => '.nb-pro-badge'],
                supports: [],
                renderer: $noop,
                elementorType: null,
            ),
            new WidgetDefinition(
                type: 'pro.animated_headline',
                label: 'تیتر انیمیشنی (Pro)',
                category: 'pro',
                icon: 'sparkles',
                keywords: ['headline', 'animated', 'تیتر'],
                tier: WidgetDefinition::TIER_PRO,
                isDynamic: true,
                controls: ControlSchema::normalize([
                    'text' => ['type' => 'text', 'tab' => 'content', 'section' => 'متن', 'label' => 'متن کامل', 'default' => ''],
                    'prefix' => ['type' => 'text', 'tab' => 'content', 'section' => 'متن', 'label' => 'پیشوند', 'default' => ''],
                    'highlight' => ['type' => 'text', 'tab' => 'content', 'section' => 'متن', 'label' => 'متن برجسته', 'default' => ''],
                    'suffix' => ['type' => 'text', 'tab' => 'content', 'section' => 'متن', 'label' => 'پسوند', 'default' => ''],
                ]),
                parts: ['headline' => '.nb-pro-animated-headline'],
                supports: ['dynamic'],
                renderer: $noop,
                elementorType: 'animated-headline',
            ),
            new WidgetDefinition(
                type: 'pro.call_to_action',
                label: 'باکس فراخوان اقدام CTA (Pro)',
                category: 'pro',
                icon: 'megaphone',
                keywords: ['cta', 'call to action', 'فراخوان'],
                tier: WidgetDefinition::TIER_PRO,
                isDynamic: true,
                controls: ControlSchema::normalize([
                    'title' => ['type' => 'text', 'tab' => 'content', 'section' => 'محتوا', 'label' => 'عنوان', 'default' => '', 'dynamic' => true],
                    'description' => ['type' => 'textarea', 'tab' => 'content', 'section' => 'محتوا', 'label' => 'توضیحات', 'default' => ''],
                    'label' => ['type' => 'text', 'tab' => 'content', 'section' => 'دکمه', 'label' => 'متن دکمه', 'default' => 'شروع'],
                    'url' => ['type' => 'url', 'tab' => 'content', 'section' => 'دکمه', 'label' => 'لینک دکمه', 'default' => '#'],
                ]),
                parts: ['wrapper' => '.nb-pro-cta', 'button' => '.nb-pro-cta-btn'],
                supports: ['dynamic', 'link'],
                renderer: $noop,
                elementorType: 'call-to-action',
            ),
            new WidgetDefinition(
                type: 'pro.price_list',
                label: 'لیست قیمت و منو (Pro)',
                category: 'pro',
                icon: 'list',
                keywords: ['price list', 'menu', 'لیست قیمت'],
                tier: WidgetDefinition::TIER_PRO,
                isDynamic: true,
                controls: ControlSchema::normalize([
                    'items' => ['type' => 'textarea', 'tab' => 'content', 'section' => 'آیتم‌ها', 'label' => 'عنوان|قیمت (هر خط یک مورد)', 'default' => ''],
                ]),
                parts: ['wrapper' => '.nb-pro-price-list', 'row' => '.nb-pro-price-row'],
                supports: [],
                renderer: $noop,
                elementorType: 'price-list',
            ),
            new WidgetDefinition(
                type: 'pro.table_of_contents',
                label: 'فهرست مطالب خودکار (Pro)',
                category: 'pro',
                icon: 'list-tree',
                keywords: ['toc', 'contents', 'فهرست مطالب'],
                tier: WidgetDefinition::TIER_PRO,
                isDynamic: true,
                controls: ControlSchema::normalize([
                    'title' => ['type' => 'text', 'tab' => 'content', 'section' => 'تنظیمات', 'label' => 'عنوان', 'default' => 'فهرست مطالب'],
                    'levels' => ['type' => 'text', 'tab' => 'content', 'section' => 'تنظیمات', 'label' => 'سطوح تیتر (مثل h2,h3)', 'default' => 'h2,h3'],
                ]),
                parts: ['wrapper' => '.nb-pro-toc', 'list' => '.nb-pro-toc-list'],
                supports: [],
                renderer: $noop,
                elementorType: 'table-of-contents',
            ),
            ...ProExtraWidgets::definitions(),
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
