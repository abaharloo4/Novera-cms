<?php

declare(strict_types=1);

namespace App\Localization\Domain;

final class LocaleManager
{
    /** @var array<string, LocaleConfig> */
    private array $locales = [];

    private string $defaultCode = 'fa';

    private string $currentCode = 'fa';

    public function __construct()
    {
        $this->register(new LocaleConfig(code: 'fa', name: 'فارسی', direction: 'rtl', isDefault: true, urlPrefix: ''));
        $this->register(new LocaleConfig(code: 'en', name: 'English', direction: 'ltr', isDefault: false, urlPrefix: 'en'));
    }

    public function register(LocaleConfig $locale): void
    {
        $this->locales[$locale->code] = $locale;

        if ($locale->isDefault) {
            $this->defaultCode = $locale->code;
        }
    }

    /**
     * @return array<string, LocaleConfig>
     */
    public function all(): array
    {
        return $this->locales;
    }

    public function default(): LocaleConfig
    {
        return $this->locales[$this->defaultCode];
    }

    public function current(): LocaleConfig
    {
        return $this->locales[$this->currentCode] ?? $this->default();
    }

    public function setCurrent(string $code): LocaleConfig
    {
        if (isset($this->locales[$code])) {
            $this->currentCode = $code;
        } else {
            $this->currentCode = $this->defaultCode;
        }

        return $this->current();
    }

    public function resolveFromPath(string $path): LocaleConfig
    {
        $trimmed = trim($path, '/');
        $firstSegment = explode('/', $trimmed)[0];

        foreach ($this->locales as $locale) {
            if ($locale->urlPrefix !== '' && $locale->urlPrefix === $firstSegment) {
                return $locale;
            }
        }

        return $this->default();
    }

    public function stripPrefix(string $path, LocaleConfig $locale): string
    {
        $trimmed = trim($path, '/');

        if ($locale->urlPrefix === '') {
            return '/'.$trimmed;
        }

        if ($trimmed === $locale->urlPrefix) {
            return '/';
        }

        $prefixWithSlash = $locale->urlPrefix.'/';
        if (str_starts_with($trimmed, $prefixWithSlash)) {
            return '/'.substr($trimmed, strlen($prefixWithSlash));
        }

        return '/'.$trimmed;
    }

    public function localizedPath(string $path, string $localeCode): string
    {
        $locale = $this->locales[$localeCode] ?? $this->default();
        $clean = ltrim($path, '/');

        if ($locale->urlPrefix === '') {
            return '/'.$clean;
        }

        return $clean === '' ? '/'.$locale->urlPrefix : '/'.$locale->urlPrefix.'/'.$clean;
    }

    /**
     * @param  array<string, string>  $localePaths  Map of locale code => path (without prefix)
     * @return array<string, string> Map of hreflang => full URL
     */
    public function hreflangMap(string $baseUrl, array $localePaths): array
    {
        $base = rtrim($baseUrl, '/');
        $map = [];

        foreach ($localePaths as $code => $path) {
            if (! isset($this->locales[$code])) {
                continue;
            }

            $map[$code] = $base.$this->localizedPath($path, $code);
        }

        if (isset($map[$this->defaultCode])) {
            $map['x-default'] = $map[$this->defaultCode];
        }

        return $map;
    }
}
