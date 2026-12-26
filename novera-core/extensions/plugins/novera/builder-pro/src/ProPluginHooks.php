<?php

declare(strict_types=1);

namespace Novera\BuilderPro;

use Novera\BuilderPro\Conditions\DisplayConditionEvaluator;
use Novera\BuilderPro\Dynamic\BindingResolver;

final class ProPluginHooks
{
    public function __construct(
        private readonly DisplayConditionEvaluator $conditions,
        private readonly BindingResolver $bindings,
    ) {
        $this->bindings->registerPath('site.name', static fn (array $ctx): string => is_string($ctx['site_name'] ?? null) ? $ctx['site_name'] : 'نوورا CMS');
        $this->bindings->registerPath('post.title', static fn (array $ctx): string => is_string($ctx['title'] ?? null) ? $ctx['title'] : '');
        $this->bindings->registerPath('post.excerpt', static fn (array $ctx): string => is_string($ctx['excerpt'] ?? null) ? $ctx['excerpt'] : '');
        $this->bindings->registerPath('user.name', static fn (array $ctx): string => is_string($ctx['user_name'] ?? null) ? $ctx['user_name'] : 'کاربر مهمان');
    }

    /**
     * @param  array<string, mixed>  $slotMeta
     * @param  array<string, mixed>  $context
     */
    public function renderDynamicSlot(string $currentHtml, string $slotId, array $slotMeta, array $context): string
    {
        $type = is_string($slotMeta['type'] ?? null) ? $slotMeta['type'] : '';
        if (! str_starts_with($type, 'pro.')) {
            return $currentHtml;
        }

        /** @var array<string, mixed> $nodeConditions */
        $nodeConditions = is_array($slotMeta['conditions'] ?? null) ? $slotMeta['conditions'] : [];
        if (! $this->conditions->shouldRender($nodeConditions, $context)) {
            return '';
        }

        /** @var array<string, mixed> $settings */
        $settings = is_array($slotMeta['settings'] ?? null) ? $slotMeta['settings'] : [];
        /** @var array<string, mixed> $nodeBindings */
        $nodeBindings = is_array($slotMeta['bindings'] ?? null) ? $slotMeta['bindings'] : [];

        foreach ($nodeBindings as $field => $path) {
            if (is_string($path) && $path !== '') {
                $settings[$field] = $this->bindings->resolve(['$bind' => $path, 'fallback' => $settings[$field] ?? ''], $context);
            }
        }

        $class = htmlspecialchars(is_string($slotMeta['class'] ?? null) ? $slotMeta['class'] : "nb-n-{$slotId}", ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return match ($type) {
            'pro.posts_grid' => $this->renderPostsGrid($settings, $class, $context),
            'pro.slider' => $this->renderSlider($settings, $class),
            'pro.pricing_table' => $this->renderPricingTable($settings, $class),
            'pro.testimonial' => $this->renderTestimonial($settings, $class),
            'pro.form' => $this->renderForm($settings, $class),
            'pro.countdown' => $this->renderCountdown($settings, $class),
            'pro.gallery' => $this->renderGallery($settings, $class),
            'pro.accordion' => $this->renderAccordion($settings, $class),
            'pro.tabs' => $this->renderAccordion($settings, $class),
            'pro.map' => $this->renderMap($settings, $class),
            'pro.trust_badges' => $this->renderTrustBadges($settings, $class),
            'pro.animated_headline' => $this->renderAnimatedHeadline($settings, $class),
            'pro.call_to_action' => $this->renderCallToAction($settings, $class),
            'pro.price_list' => $this->renderPriceList($settings, $class),
            'pro.table_of_contents' => $this->renderTableOfContents($settings, $class),
            default => $currentHtml,
        };
    }

    /**
     * @param  array<string, mixed>  $settings
     * @param  array<string, mixed>  $context
     */
    private function renderPostsGrid(array $settings, string $class, array $context): string
    {
        $cols = is_numeric($settings['columns'] ?? null) ? max(1, min(6, (int) $settings['columns'])) : 3;
        /** @var list<array{title?: string, url?: string, excerpt?: string}> $posts */
        $posts = is_array($context['recent_posts'] ?? null) ? $context['recent_posts'] : [];

        if ($posts === []) {
            return "<div class=\"nb-pro-posts-grid {$class}\" data-pro-block=\"posts_grid\"></div>";
        }

        $cards = array_map(static function (array $p): string {
            $title = htmlspecialchars((string) ($p['title'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $url = htmlspecialchars((string) ($p['url'] ?? '#'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $excerpt = htmlspecialchars((string) ($p['excerpt'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

            return "<article class=\"nb-pro-card\" style=\"border:1px solid #e7e5e4;border-radius:10px;padding:16px;\"><h3><a href=\"{$url}\">{$title}</a></h3><p>{$excerpt}</p></article>";
        }, $posts);

        return "<div class=\"nb-pro-posts-grid {$class}\" style=\"display:grid;grid-template-columns:repeat({$cols},minmax(0,1fr));gap:16px;\">".implode('', $cards).'</div>';
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function renderSlider(array $settings, string $class): string
    {
        $raw = is_scalar($settings['slides'] ?? null) ? (string) $settings['slides'] : '';
        $lines = array_values(array_filter(array_map('trim', explode("\n", $raw)), static fn (string $l): bool => $l !== ''));
        $items = [];
        foreach ($lines as $line) {
            $parts = explode('|', $line, 2);
            $title = htmlspecialchars(trim($parts[0]), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $desc = htmlspecialchars(trim($parts[1] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $items[] = "<div class=\"nb-pro-slide\" style=\"padding:20px;border:1px solid #e7e5e4;border-radius:10px;\"><strong>{$title}</strong><p>{$desc}</p></div>";
        }

        return "<div class=\"nb-pro-slider {$class}\" style=\"display:grid;gap:12px;\">".implode('', $items).'</div>';
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function renderPricingTable(array $settings, string $class): string
    {
        $title = htmlspecialchars(is_scalar($settings['title'] ?? null) ? (string) $settings['title'] : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $price = htmlspecialchars(is_scalar($settings['price'] ?? null) ? (string) $settings['price'] : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $rawFeatures = is_scalar($settings['features'] ?? null) ? (string) $settings['features'] : '';
        $features = array_values(array_filter(array_map('trim', explode("\n", $rawFeatures)), static fn (string $l): bool => $l !== ''));
        $lis = array_map(static fn (string $f): string => '<li>✓ '.htmlspecialchars($f, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</li>', $features);

        return "<div class=\"nb-pro-pricing {$class}\" style=\"border:1px solid #0f766e;border-radius:12px;padding:24px;\"><h3>{$title}</h3><div style=\"font-size:1.5rem;font-weight:700;margin:8px 0;\">{$price}</div><ul style=\"list-style:none;padding:0;margin:0;display:grid;gap:6px;\">".implode('', $lis).'</ul></div>';
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function renderTestimonial(array $settings, string $class): string
    {
        $quote = htmlspecialchars(is_scalar($settings['quote'] ?? null) ? (string) $settings['quote'] : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $author = htmlspecialchars(is_scalar($settings['author'] ?? null) ? (string) $settings['author'] : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return "<blockquote class=\"nb-pro-testimonial {$class}\" style=\"border-inline-start:4px solid #0f766e;padding:12px 16px;margin:0;\"><p>{$quote}</p><footer>— {$author}</footer></blockquote>";
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function renderForm(array $settings, string $class): string
    {
        $title = htmlspecialchars(is_scalar($settings['title'] ?? null) ? (string) $settings['title'] : 'فرم', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $submit = htmlspecialchars(is_scalar($settings['submit_label'] ?? null) ? (string) $settings['submit_label'] : 'ارسال', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return "<form class=\"nb-pro-form {$class}\" method=\"post\" style=\"display:grid;gap:12px;border:1px solid #e7e5e4;border-radius:10px;padding:20px;\"><h3>{$title}</h3><input type=\"text\" name=\"name\" placeholder=\"نام\" required style=\"padding:8px;border:1px solid #d6d3d1;border-radius:6px;\"><textarea name=\"message\" rows=\"3\" placeholder=\"پیام شما\" required style=\"padding:8px;border:1px solid #d6d3d1;border-radius:6px;\"></textarea><button type=\"submit\" style=\"background:#0f766e;color:#fff;padding:10px 16px;border:none;border-radius:8px;\">{$submit}</button></form>";
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function renderCountdown(array $settings, string $class): string
    {
        $target = htmlspecialchars(is_scalar($settings['target_date'] ?? null) ? (string) $settings['target_date'] : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $label = htmlspecialchars(is_scalar($settings['label'] ?? null) ? (string) $settings['label'] : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return "<div class=\"nb-pro-countdown {$class}\" data-target-date=\"{$target}\" style=\"padding:16px;border:1px solid #0f766e;border-radius:10px;text-align:center;\"><strong>{$label}</strong><div style=\"font-family:monospace;font-size:1.25rem;margin-top:6px;\">{$target}</div></div>";
    }

    private function safeUrl(string $raw): string
    {
        $trimmed = trim($raw);
        if ($trimmed === '' || str_starts_with($trimmed, '//') || str_starts_with($trimmed, '/\\')) {
            return '#';
        }

        if (preg_match('/^(https?:|mailto:|tel:|\/|#)/i', $trimmed) !== 1) {
            return '#';
        }

        return htmlspecialchars($trimmed, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** @param array<string, mixed> $settings */
    private function renderGallery(array $settings, string $class): string
    {
        $raw = is_scalar($settings['images'] ?? null) ? (string) $settings['images'] : '';
        $cols = is_numeric($settings['columns'] ?? null) ? max(1, min(6, (int) $settings['columns'])) : 3;
        $urls = array_values(array_filter(array_map('trim', explode("\n", $raw)), static fn (string $u): bool => $u !== ''));
        $imgs = array_map(fn (string $u): string => '<img src="'.$this->safeUrl($u).'" alt="" loading="lazy" style="width:100%;border-radius:8px;">', $urls);

        return "<div class=\"nb-pro-gallery {$class}\" style=\"display:grid;grid-template-columns:repeat({$cols},minmax(0,1fr));gap:12px;\">".implode('', $imgs).'</div>';
    }

    /** @param array<string, mixed> $settings */
    private function renderAccordion(array $settings, string $class): string
    {
        $raw = is_scalar($settings['items'] ?? null) ? (string) $settings['items'] : '';
        $lines = array_values(array_filter(array_map('trim', explode("\n", $raw)), static fn (string $l): bool => $l !== ''));
        $blocks = [];
        foreach ($lines as $line) {
            $parts = explode('|', $line, 2);
            $q = htmlspecialchars(trim($parts[0]), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $a = htmlspecialchars(trim($parts[1] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $blocks[] = "<details style=\"border:1px solid #e7e5e4;border-radius:8px;padding:10px 14px;\"><summary style=\"cursor:pointer;font-weight:600;\">{$q}</summary><p style=\"margin-top:8px;\">{$a}</p></details>";
        }

        return "<div class=\"nb-pro-accordion {$class}\" style=\"display:grid;gap:8px;\">".implode('', $blocks).'</div>';
    }

    /** @param array<string, mixed> $settings */
    private function renderMap(array $settings, string $class): string
    {
        $address = htmlspecialchars(is_scalar($settings['address'] ?? null) ? (string) $settings['address'] : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $lat = htmlspecialchars(is_scalar($settings['lat'] ?? null) ? (string) $settings['lat'] : '35.6892', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $lng = htmlspecialchars(is_scalar($settings['lng'] ?? null) ? (string) $settings['lng'] : '51.3890', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $osm = "https://www.openstreetmap.org/?mlat={$lat}&mlon={$lng}#map=15/{$lat}/{$lng}";

        return "<div class=\"nb-pro-map {$class}\" style=\"border:1px solid #e7e5e4;border-radius:10px;padding:16px;\"><strong>موقعیت:</strong> {$address} — <a href=\"{$osm}\" target=\"_blank\" rel=\"noopener noreferrer\">مشاهده نقشه</a></div>";
    }

    /** @param array<string, mixed> $settings */
    private function renderTrustBadges(array $settings, string $class): string
    {
        $enamadRaw = is_scalar($settings['enamad_url'] ?? null) ? (string) $settings['enamad_url'] : '';
        $samandehiRaw = is_scalar($settings['samandehi_url'] ?? null) ? (string) $settings['samandehi_url'] : '';
        $links = [];
        if (trim($enamadRaw) !== '') {
            $links[] = "<a href=\"{$this->safeUrl($enamadRaw)}\" target=\"_blank\" rel=\"noopener noreferrer\" style=\"padding:8px 14px;border:1px solid #d6d3d1;border-radius:8px;\">اینماد</a>";
        }
        if (trim($samandehiRaw) !== '') {
            $links[] = "<a href=\"{$this->safeUrl($samandehiRaw)}\" target=\"_blank\" rel=\"noopener noreferrer\" style=\"padding:8px 14px;border:1px solid #d6d3d1;border-radius:8px;\">ساماندهی</a>";
        }

        return "<div class=\"nb-pro-trust-badges {$class}\" style=\"display:flex;gap:12px;\">".implode('', $links).'</div>';
    }

    /** @param array<string, mixed> $settings */
    private function renderAnimatedHeadline(array $settings, string $class): string
    {
        $text = htmlspecialchars(is_scalar($settings['text'] ?? null) ? (string) $settings['text'] : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return "<h2 class=\"nb-pro-animated-headline {$class}\" style=\"font-weight:800;color:#0f766e;\">{$text}</h2>";
    }

    /** @param array<string, mixed> $settings */
    private function renderCallToAction(array $settings, string $class): string
    {
        $title = htmlspecialchars(is_scalar($settings['title'] ?? null) ? (string) $settings['title'] : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $label = htmlspecialchars(is_scalar($settings['label'] ?? null) ? (string) $settings['label'] : 'شروع', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $url = $this->safeUrl(is_scalar($settings['url'] ?? null) ? (string) $settings['url'] : '#');

        return "<div class=\"nb-pro-cta {$class}\" style=\"padding:24px;border-radius:12px;background:#f0fdfa;border:1px solid #99f6e4;display:flex;justify-content:space-between;align-items:center;\"><strong>{$title}</strong><a href=\"{$url}\" style=\"background:#0f766e;color:#fff;padding:10px 18px;border-radius:8px;\">{$label}</a></div>";
    }

    /** @param array<string, mixed> $settings */
    private function renderPriceList(array $settings, string $class): string
    {
        $raw = is_scalar($settings['items'] ?? null) ? (string) $settings['items'] : '';
        $lines = array_values(array_filter(array_map('trim', explode("\n", $raw)), static fn (string $l): bool => $l !== ''));
        $rows = [];
        foreach ($lines as $line) {
            $parts = explode('|', $line, 2);
            $name = htmlspecialchars(trim($parts[0]), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $price = htmlspecialchars(trim($parts[1] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $rows[] = "<div style=\"display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px dashed #e7e5e4;\"><span>{$name}</span><strong>{$price}</strong></div>";
        }

        return "<div class=\"nb-pro-price-list {$class}\">".implode('', $rows).'</div>';
    }

    /** @param array<string, mixed> $settings */
    private function renderTableOfContents(array $settings, string $class): string
    {
        $title = htmlspecialchars(is_scalar($settings['title'] ?? null) ? (string) $settings['title'] : 'فهرست مطالب', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return "<nav class=\"nb-pro-toc {$class}\" style=\"border:1px solid #e7e5e4;border-radius:10px;padding:16px;\"><strong>{$title}</strong></nav>";
    }
}
