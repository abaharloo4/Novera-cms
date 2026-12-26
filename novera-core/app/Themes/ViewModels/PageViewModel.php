<?php

declare(strict_types=1);

namespace App\Themes\ViewModels;

final readonly class PageViewModel
{
    /**
     * @param  array<string, string>  $hreflangs
     * @param  array<string, mixed>  $customFields
     */
    public function __construct(
        public string $title,
        public string $slug,
        public string $locale,
        public string $direction,
        public string $compiledHtml,
        public string $compiledCss = '',
        public ?string $metaDescription = null,
        public array $hreflangs = [],
        public array $customFields = [],
    ) {}
}
