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
        $this->bindings->registerPath('site.url', static fn (array $ctx): string => is_string($ctx['site_url'] ?? null) ? $ctx['site_url'] : '');
        $this->bindings->registerPath('post.title', static fn (array $ctx): string => is_string($ctx['title'] ?? null) ? $ctx['title'] : '');
        $this->bindings->registerPath('post.excerpt', static fn (array $ctx): string => is_string($ctx['excerpt'] ?? null) ? $ctx['excerpt'] : '');
        $this->bindings->registerPath('post.url', static fn (array $ctx): string => is_string($ctx['post_url'] ?? null) ? $ctx['post_url'] : '');
        $this->bindings->registerPath('post.date_jalali', static fn (array $ctx): string => is_string($ctx['post_date_jalali'] ?? null) ? $ctx['post_date_jalali'] : '');
        $this->bindings->registerPath('post.author_name', static fn (array $ctx): string => is_string($ctx['post_author_name'] ?? null) ? $ctx['post_author_name'] : '');
        $this->bindings->registerPath('archive.title', static fn (array $ctx): string => is_string($ctx['archive_title'] ?? null) ? $ctx['archive_title'] : '');
        $this->bindings->registerPath('archive.description', static fn (array $ctx): string => is_string($ctx['archive_description'] ?? null) ? $ctx['archive_description'] : '');
        $this->bindings->registerPath('author.name', static fn (array $ctx): string => is_string($ctx['author_name'] ?? null) ? $ctx['author_name'] : '');
        $this->bindings->registerPath('author.bio', static fn (array $ctx): string => is_string($ctx['author_bio'] ?? null) ? $ctx['author_bio'] : '');
        $this->bindings->registerPath('term.name', static fn (array $ctx): string => is_string($ctx['term_name'] ?? null) ? $ctx['term_name'] : '');
        $this->bindings->registerPath('term.slug', static fn (array $ctx): string => is_string($ctx['term_slug'] ?? null) ? $ctx['term_slug'] : '');
        $this->bindings->registerPath('request.param', static function (array $ctx): string {
            $allowed = ['q', 'page', 'sort', 'category', 'tag'];
            $key = is_string($ctx['request_param_key'] ?? null) ? $ctx['request_param_key'] : '';
            if (! in_array($key, $allowed, true)) {
                return '';
            }
            $params = is_array($ctx['request_params'] ?? null) ? $ctx['request_params'] : [];

            return is_scalar($params[$key] ?? null) ? (string) $params[$key] : '';
        });
        $this->bindings->registerPath('user.name', static fn (array $ctx): string => is_string($ctx['user_name'] ?? null) ? $ctx['user_name'] : 'کاربر مهمان');
        $this->bindings->registerPath('user.email', static fn (array $ctx): string => is_string($ctx['user_email'] ?? null) ? $ctx['user_email'] : '');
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
            'pro.form' => $this->renderForm($settings, $class, $context),
            'pro.countdown' => $this->renderCountdown($settings, $class),
            'pro.gallery' => $this->renderGallery($settings, $class),
            'pro.accordion' => $this->renderAccordion($settings, $class),
            'pro.tabs' => $this->renderTabs($settings, $class),
            'pro.map' => $this->renderMap($settings, $class),
            'pro.trust_badges' => $this->renderTrustBadges($settings, $class),
            'pro.animated_headline' => $this->renderAnimatedHeadline($settings, $class),
            'pro.call_to_action' => $this->renderCallToAction($settings, $class),
            'pro.price_list' => $this->renderPriceList($settings, $class),
            'pro.table_of_contents' => $this->renderTableOfContents($settings, $class, $context),
            default => ProExtraRenderers::render($type, $settings, $class, $context) ?? $currentHtml,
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
            return "<div class=\"nb-pro-posts-grid nb-cols-{$cols} {$class}\" data-pro-block=\"posts_grid\"></div>";
        }

        $cards = array_map(static function (array $p): string {
            $title = htmlspecialchars((string) ($p['title'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $url = htmlspecialchars((string) ($p['url'] ?? '#'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $excerpt = htmlspecialchars((string) ($p['excerpt'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

            return "<article class=\"nb-pro-card\"><h3><a href=\"{$url}\">{$title}</a></h3><p>{$excerpt}</p></article>";
        }, $posts);

        return "<div class=\"nb-pro-posts-grid nb-cols-{$cols} {$class}\" data-pro-block=\"posts_grid\">".implode('', $cards).'</div>';
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function renderSlider(array $settings, string $class): string
    {
        $raw = is_scalar($settings['slides'] ?? null) ? (string) $settings['slides'] : '';
        $lines = array_values(array_filter(array_map('trim', explode("\n", $raw)), static fn (string $l): bool => $l !== ''));
        $items = [];
        foreach ($lines as $idx => $line) {
            $parts = explode('|', $line, 2);
            $title = htmlspecialchars(trim($parts[0]), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $desc = htmlspecialchars(trim($parts[1] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $activeAttr = $idx === 0 ? ' data-active="true"' : '';
            $items[] = "<div class=\"nb-pro-slide\" data-nv-slide=\"{$idx}\"{$activeAttr}><strong>{$title}</strong><p>{$desc}</p></div>";
        }

        $autoplay = ! empty($settings['autoplay']) ? ' data-autoplay="true"' : '';

        return "<div class=\"nb-pro-slider {$class}\" data-nv-slider{$autoplay} role=\"region\" aria-roledescription=\"carousel\">".implode('', $items).'</div>';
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

        $cta = '';
        $ctaUrl = is_scalar($settings['cta_url'] ?? null) ? (string) $settings['cta_url'] : '';
        if (trim($ctaUrl) !== '') {
            $ctaLabel = htmlspecialchars(is_scalar($settings['cta_label'] ?? null) ? (string) $settings['cta_label'] : 'انتخاب پلن', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $cta = '<a class="nb-pro-pricing-cta" href="'.$this->safeUrl($ctaUrl)."\">{$ctaLabel}</a>";
        }

        return "<div class=\"nb-pro-pricing {$class}\"><h3>{$title}</h3><div class=\"nb-pro-pricing-price\">{$price}</div><ul class=\"nb-pro-pricing-features\">".implode('', $lis)."</ul>{$cta}</div>";
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function renderTestimonial(array $settings, string $class): string
    {
        $quote = htmlspecialchars(is_scalar($settings['quote'] ?? null) ? (string) $settings['quote'] : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $author = htmlspecialchars(is_scalar($settings['author'] ?? null) ? (string) $settings['author'] : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $role = htmlspecialchars(is_scalar($settings['role'] ?? null) ? (string) $settings['role'] : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $roleHtml = $role !== '' ? " <span class=\"nb-pro-testimonial-role\">({$role})</span>" : '';

        return "<blockquote class=\"nb-pro-testimonial {$class}\"><p>{$quote}</p><footer>— {$author}{$roleHtml}</footer></blockquote>";
    }

    /**
     * @param  array<string, mixed>  $settings
     * @param  array<string, mixed>  $context
     */
    private function renderForm(array $settings, string $class, array $context): string
    {
        $title = htmlspecialchars(is_scalar($settings['title'] ?? null) ? (string) $settings['title'] : 'فرم', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $submit = htmlspecialchars(is_scalar($settings['submit_label'] ?? null) ? (string) $settings['submit_label'] : 'ارسال', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $action = $this->safeUrl(is_scalar($settings['action'] ?? null) ? (string) $settings['action'] : '/forms/submit');
        $csrfRaw = is_string($context['csrf_token'] ?? null)
            ? $context['csrf_token']
            : (function_exists('csrf_token') ? (string) csrf_token() : '');
        $csrfField = $csrfRaw !== ''
            ? '<input type="hidden" name="_token" value="'.htmlspecialchars($csrfRaw, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'">'
            : '';

        return "<form class=\"nb-pro-form {$class}\" method=\"post\" action=\"{$action}\">{$csrfField}<h3>{$title}</h3><input type=\"text\" name=\"name\" placeholder=\"نام\" required><textarea name=\"message\" rows=\"3\" placeholder=\"پیام شما\" required></textarea><button type=\"submit\">{$submit}</button></form>";
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function renderCountdown(array $settings, string $class): string
    {
        $target = htmlspecialchars(is_scalar($settings['target_date'] ?? null) ? (string) $settings['target_date'] : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $label = htmlspecialchars(is_scalar($settings['label'] ?? null) ? (string) $settings['label'] : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return "<div class=\"nb-pro-countdown {$class}\" data-nv-countdown data-target-date=\"{$target}\"><strong>{$label}</strong><time datetime=\"{$target}\" class=\"nb-pro-countdown-display\">{$target}</time></div>";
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
        $imgs = array_map(fn (string $u): string => '<img src="'.$this->safeUrl($u).'" alt="" loading="lazy" class="nb-pro-gallery-img">', $urls);

        return "<div class=\"nb-pro-gallery nb-cols-{$cols} {$class}\">".implode('', $imgs).'</div>';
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
            $blocks[] = "<details class=\"nb-pro-accordion-item\"><summary>{$q}</summary><p>{$a}</p></details>";
        }

        return "<div class=\"nb-pro-accordion {$class}\">".implode('', $blocks).'</div>';
    }

    /** @param array<string, mixed> $settings */
    private function renderTabs(array $settings, string $class): string
    {
        $raw = is_scalar($settings['items'] ?? null) ? (string) $settings['items'] : '';
        $lines = array_values(array_filter(array_map('trim', explode("\n", $raw)), static fn (string $l): bool => $l !== ''));
        $buttons = [];
        $panels = [];
        foreach ($lines as $idx => $line) {
            $parts = explode('|', $line, 2);
            $label = htmlspecialchars(trim($parts[0]), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $content = htmlspecialchars(trim($parts[1] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $selected = $idx === 0 ? 'true' : 'false';
            $hidden = $idx === 0 ? '' : ' hidden';
            $tabId = "{$class}-tab-{$idx}";
            $panelId = "{$class}-panel-{$idx}";
            $buttons[] = "<button type=\"button\" role=\"tab\" id=\"{$tabId}\" aria-controls=\"{$panelId}\" aria-selected=\"{$selected}\">{$label}</button>";
            $panels[] = "<div role=\"tabpanel\" id=\"{$panelId}\" aria-labelledby=\"{$tabId}\"{$hidden}><p>{$content}</p></div>";
        }

        return "<div class=\"nb-pro-tabs {$class}\" data-nv-tabs><div role=\"tablist\" class=\"nb-pro-tabs-list\">".implode('', $buttons).'</div>'.implode('', $panels).'</div>';
    }

    /** @param array<string, mixed> $settings */
    private function renderMap(array $settings, string $class): string
    {
        $address = htmlspecialchars(is_scalar($settings['address'] ?? null) ? (string) $settings['address'] : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $lat = htmlspecialchars(is_scalar($settings['lat'] ?? null) ? (string) $settings['lat'] : '35.6892', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $lng = htmlspecialchars(is_scalar($settings['lng'] ?? null) ? (string) $settings['lng'] : '51.3890', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $osm = "https://www.openstreetmap.org/?mlat={$lat}&mlon={$lng}#map=15/{$lat}/{$lng}";

        return "<div class=\"nb-pro-map {$class}\"><strong>موقعیت:</strong> {$address} — <a href=\"{$osm}\" target=\"_blank\" rel=\"noopener noreferrer\">مشاهده نقشه</a></div>";
    }

    /** @param array<string, mixed> $settings */
    private function renderTrustBadges(array $settings, string $class): string
    {
        $enamadRaw = is_scalar($settings['enamad_url'] ?? null) ? (string) $settings['enamad_url'] : '';
        $samandehiRaw = is_scalar($settings['samandehi_url'] ?? null) ? (string) $settings['samandehi_url'] : '';
        $links = [];
        if (trim($enamadRaw) !== '') {
            $links[] = "<a class=\"nb-pro-badge\" href=\"{$this->safeUrl($enamadRaw)}\" target=\"_blank\" rel=\"noopener noreferrer\">اینماد</a>";
        }
        if (trim($samandehiRaw) !== '') {
            $links[] = "<a class=\"nb-pro-badge\" href=\"{$this->safeUrl($samandehiRaw)}\" target=\"_blank\" rel=\"noopener noreferrer\">ساماندهی</a>";
        }

        return "<div class=\"nb-pro-trust-badges {$class}\">".implode('', $links).'</div>';
    }

    /** @param array<string, mixed> $settings */
    private function renderAnimatedHeadline(array $settings, string $class): string
    {
        $text = htmlspecialchars(is_scalar($settings['text'] ?? null) ? (string) $settings['text'] : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return "<h2 class=\"nb-pro-animated-headline {$class}\" data-nv-animated-headline>{$text}</h2>";
    }

    /** @param array<string, mixed> $settings */
    private function renderCallToAction(array $settings, string $class): string
    {
        $title = htmlspecialchars(is_scalar($settings['title'] ?? null) ? (string) $settings['title'] : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $label = htmlspecialchars(is_scalar($settings['label'] ?? null) ? (string) $settings['label'] : 'شروع', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $url = $this->safeUrl(is_scalar($settings['url'] ?? null) ? (string) $settings['url'] : '#');

        return "<div class=\"nb-pro-cta {$class}\"><strong>{$title}</strong><a class=\"nb-pro-cta-btn\" href=\"{$url}\">{$label}</a></div>";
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
            $rows[] = "<div class=\"nb-pro-price-row\"><span>{$name}</span><strong>{$price}</strong></div>";
        }

        return "<div class=\"nb-pro-price-list {$class}\">".implode('', $rows).'</div>';
    }

    /**
     * @param  array<string, mixed>  $settings
     * @param  array<string, mixed>  $context
     */
    private function renderTableOfContents(array $settings, string $class, array $context): string
    {
        $title = htmlspecialchars(is_scalar($settings['title'] ?? null) ? (string) $settings['title'] : 'فهرست مطالب', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        /** @var list<array{id?: string, text?: string}> $headings */
        $headings = is_array($context['headings'] ?? null) ? $context['headings'] : [];
        $items = [];
        foreach ($headings as $heading) {
            $id = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) ($heading['id'] ?? '')) ?? '';
            $text = htmlspecialchars((string) ($heading['text'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            if ($id !== '' && $text !== '') {
                $items[] = "<li><a href=\"#{$id}\">{$text}</a></li>";
            }
        }

        $list = $items !== [] ? '<ul class="nb-pro-toc-list">'.implode('', $items).'</ul>' : '';

        return "<nav class=\"nb-pro-toc {$class}\" aria-label=\"{$title}\"><strong>{$title}</strong>{$list}</nav>";
    }
}
