<?php

declare(strict_types=1);

namespace Novera\BuilderPro;

final class ProExtraRenderers
{
    /**
     * @param  array<string, mixed>  $settings
     * @param  array<string, mixed>  $context
     */
    public static function render(string $type, array $settings, string $class, array $context): ?string
    {
        $esc = static fn (mixed $v): string => htmlspecialchars(is_scalar($v) ? (string) $v : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeUrl = static function (mixed $raw): string {
            $trimmed = trim(is_scalar($raw) ? (string) $raw : '');
            if ($trimmed === '' || str_starts_with($trimmed, '//') || str_starts_with($trimmed, '/\\')) {
                return '#';
            }

            return preg_match('/^(https?:|mailto:|tel:|\/|#)/i', $trimmed) === 1
                ? htmlspecialchars($trimmed, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                : '#';
        };

        return match ($type) {
            'pro.loop_grid' => sprintf('<div class="nb-pro-loop-grid %s" data-nv-loop-grid data-template-id="%s"></div>', $class, $esc($settings['template_id'] ?? '')),
            'pro.loop_carousel' => sprintf('<div class="nb-pro-loop-carousel %s" data-nv-loop-carousel data-template-id="%s" role="region" aria-roledescription="carousel"></div>', $class, $esc($settings['template_id'] ?? '')),
            'pro.taxonomy_filter' => sprintf('<nav class="nb-pro-taxonomy-filter %s" data-taxonomy="%s" aria-label="فیلتر دسته‌بندی"></nav>', $class, $esc($settings['taxonomy'] ?? 'category')),
            'pro.nav_menu' => sprintf('<nav class="nb-pro-nav-menu %s" data-menu-slug="%s" aria-label="منوی ناوبری"></nav>', $class, $esc($settings['menu_slug'] ?? 'main')),
            'pro.mega_menu' => sprintf('<nav class="nb-pro-mega-menu %s" data-menu-slug="%s" aria-label="مگا منو"></nav>', $class, $esc($settings['menu_slug'] ?? 'main')),
            'pro.off_canvas' => sprintf('<div class="nb-pro-off-canvas %s" data-side="%s"><button type="button" class="nb-off-canvas-trigger">%s</button></div>', $class, $esc($settings['side'] ?? 'start'), $esc($settings['trigger_label'] ?? 'باز کردن')),
            'pro.search' => sprintf('<form class="nb-pro-search %s" role="search" action="/search" method="get"><input type="search" name="q" placeholder="%s" aria-label="جست‌وجو"><button type="submit">جست‌وجو</button></form>', $class, $esc($settings['placeholder'] ?? 'جست‌وجو...')),
            'pro.breadcrumbs' => sprintf('<nav class="nb-pro-breadcrumbs %s" aria-label="مسیر راهنما" itemscope itemtype="https://schema.org/BreadcrumbList"><span itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem"><a itemprop="item" href="/"><span itemprop="name">%s</span></a><meta itemprop="position" content="1"></span></nav>', $class, $esc($settings['home_label'] ?? 'خانه')),
            'pro.portfolio' => sprintf('<div class="nb-pro-portfolio %s" data-nv-portfolio></div>', $class),
            'pro.gallery_pro' => sprintf('<div class="nb-pro-gallery-pro %s" data-layout="%s"></div>', $class, $esc($settings['layout'] ?? 'grid')),
            'pro.site_logo' => sprintf('<a class="nb-pro-site-logo %s" href="%s">%s</a>', $class, $safeUrl($settings['url'] ?? '/'), $esc($context['site_name'] ?? 'نوورا')),
            'pro.site_title' => self::renderTag($settings['tag'] ?? 'h1', 'nb-pro-site-title', $class, $esc($context['site_name'] ?? '')),
            'pro.page_title' => self::renderTag($settings['tag'] ?? 'h1', 'nb-pro-page-title', $class, $esc($context['title'] ?? '')),
            'pro.post_title' => self::renderTag($settings['tag'] ?? 'h1', 'nb-pro-post-title', $class, $esc($context['title'] ?? '')),
            'pro.archive_title' => sprintf('<h1 class="nb-pro-archive-title %s">%s</h1>', $class, $esc($context['archive_title'] ?? '')),
            'pro.post_excerpt' => sprintf('<p class="nb-pro-post-excerpt %s">%s</p>', $class, $esc($context['excerpt'] ?? '')),
            'pro.post_content' => ! empty($context['rendering_post_content'])
                ? sprintf('<div class="nb-pro-post-content-guarded %s" data-recursion-blocked="true"></div>', $class)
                : sprintf('<div class="nb-pro-post-content %s">%s</div>', $class, $esc($context['content'] ?? '')),
            'pro.featured_image' => sprintf('<figure class="nb-pro-featured-image %s"><img src="%s" alt="%s" loading="lazy"></figure>', $class, $safeUrl($context['featured_image'] ?? ($settings['fallback'] ?? '')), $esc($context['title'] ?? '')),
            'pro.author_box' => sprintf('<aside class="nb-pro-author-box %s"><strong>%s</strong><p>%s</p></aside>', $class, $esc($context['author_name'] ?? ''), $esc($context['author_bio'] ?? '')),
            'pro.post_info' => sprintf('<ul class="nb-pro-post-info %s"><li>%s</li><li>%s</li></ul>', $class, $esc($context['post_date_jalali'] ?? ''), $esc($context['post_author_name'] ?? '')),
            'pro.post_navigation' => sprintf('<nav class="nb-pro-post-navigation %s" aria-label="ناوبری نوشته‌ها"><span class="nb-nav-prev">%s</span><span class="nb-nav-next">%s</span></nav>', $class, $esc($settings['prev_label'] ?? 'قبلی'), $esc($settings['next_label'] ?? 'بعدی')),
            'pro.post_comments' => sprintf('<section class="nb-pro-post-comments %s" aria-label="%s"><h3>%s</h3></section>', $class, $esc($settings['title'] ?? 'دیدگاه‌ها'), $esc($settings['title'] ?? 'دیدگاه‌ها')),
            'pro.login' => sprintf('<form class="nb-pro-login %s" method="post" action="%s"><input type="email" name="email" placeholder="ایمیل" required><input type="password" name="password" placeholder="رمز عبور" required><button type="submit">%s</button></form>', $class, $safeUrl($settings['action'] ?? '/login'), $esc($settings['submit_label'] ?? 'ورود')),
            'pro.flip_box' => sprintf('<div class="nb-pro-flip-box %s" tabindex="0"><div class="nb-flip-front"><strong>%s</strong><p>%s</p></div><div class="nb-flip-back"><strong>%s</strong><p>%s</p></div></div>', $class, $esc($settings['front_title'] ?? ''), $esc($settings['front_text'] ?? ''), $esc($settings['back_title'] ?? ''), $esc($settings['back_text'] ?? '')),
            'pro.share_buttons' => sprintf('<nav class="nb-pro-share-buttons %s" aria-label="اشتراک‌گذاری" data-share-url="%s" data-networks="%s"></nav>', $class, $safeUrl($settings['url'] ?? ($context['post_url'] ?? '')), $esc($settings['networks'] ?? 'telegram,eitaa,whatsapp')),
            'pro.blockquote' => sprintf('<blockquote class="nb-pro-blockquote %s"><p>%s</p><footer>%s</footer></blockquote>', $class, $esc($settings['quote'] ?? ''), $esc($settings['author'] ?? '')),
            'pro.template' => self::renderTemplate($settings, $class, $context, $esc),
            default => null,
        };
    }

    private static function renderTag(mixed $rawTag, string $baseClass, string $class, string $text): string
    {
        $tag = is_scalar($rawTag) ? strtolower((string) $rawTag) : 'h1';
        $safeTag = in_array($tag, ['h1', 'h2', 'h3', 'h4', 'span', 'div'], true) ? $tag : 'h1';

        return "<{$safeTag} class=\"{$baseClass} {$class}\">{$text}</{$safeTag}>";
    }

    /**
     * @param  array<string, mixed>  $settings
     * @param  array<string, mixed>  $context
     * @param  callable(mixed): string  $esc
     */
    private static function renderTemplate(array $settings, string $class, array $context, callable $esc): string
    {
        $tplId = is_scalar($settings['template_id'] ?? null) ? trim((string) $settings['template_id']) : '';
        if ($tplId === '') {
            return "<div class=\"nb-pro-template {$class}\" data-template-empty=\"true\"></div>";
        }
        $stack = is_array($context['template_stack'] ?? null) ? $context['template_stack'] : [];
        if (in_array($tplId, $stack, true)) {
            return "<div class=\"nb-pro-template nb-pro-template-cycle {$class}\" data-cycle-blocked=\"true\"></div>";
        }

        return sprintf('<div class="nb-pro-template %s" data-template-id="%s"></div>', $class, $esc($tplId));
    }
}
