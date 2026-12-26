<?php

declare(strict_types=1);

namespace App\Themes;

use App\Content\Models\Menu;
use App\Core\Contracts\ModuleManifest;
use App\Core\Contracts\ModuleRegistryInterface;
use App\Localization\Domain\LocaleManager;
use App\Themes\Actions\ThemeManager;
use App\Themes\Domain\TokenResolver;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Throwable;

final class ThemesServiceProvider extends ServiceProvider
{
    public function boot(ModuleRegistryInterface $registry, ThemeManager $themes): void
    {
        $viewPaths = $themes->viewPaths();
        $this->loadViewsFrom($viewPaths, 'theme');
        $this->loadViewsFrom(base_path('extensions/themes/novera-default/views'), 'novera-default');

        View::composer(['theme::layouts.app', 'novera-default::layouts.app'], static function (\Illuminate\View\View $view) use ($themes): void {
            $localeCode = app(LocaleManager::class)->current()->code;
            $headerMenu = null;
            $footerMenu = null;

            try {
                if (Schema::hasTable('menus')) {
                    $headerMenu = Menu::query()->with('items')->where('location', 'header')->where('locale', $localeCode)->first()
                        ?? Menu::query()->with('items')->where('location', 'header')->first();
                    $footerMenu = Menu::query()->with('items')->where('location', 'footer')->where('locale', $localeCode)->first()
                        ?? Menu::query()->with('items')->where('location', 'footer')->first();
                }
            } catch (Throwable) {
                // Ignore during early boot/migrations
            }

            $themeTokensCss = '';
            $tokensPath = $themes->themePath($themes->activeSlug()).DIRECTORY_SEPARATOR.'tokens.json';
            if (! is_file($tokensPath)) {
                $tokensPath = base_path('extensions/themes/novera-default/tokens.json');
            }
            if (is_file($tokensPath)) {
                $raw = json_decode((string) file_get_contents($tokensPath), true);
                if (is_array($raw) && is_array($raw['light'] ?? null)) {
                    /** @var array<string, string> $lightTokens */
                    $lightTokens = $raw['light'];
                    $themeTokensCss = TokenResolver::toCssVariables($lightTokens, ':root');
                }
                if (is_array($raw) && is_array($raw['dark'] ?? null)) {
                    /** @var array<string, string> $darkTokens */
                    $darkTokens = $raw['dark'];
                    $themeTokensCss .= "\n".TokenResolver::toCssVariables($darkTokens, '[data-theme="dark"]');
                }
            }

            $view->with([
                'headerMenu' => $headerMenu,
                'footerMenu' => $footerMenu,
                'themeTokensCss' => $themeTokensCss,
            ]);
        });

        $registry->register(new ModuleManifest(
            id: 'novera.themes',
            name: 'Hybrid Theme Engine',
            version: '0.1.0',
            dependencies: ['novera.core', 'novera.localization'],
            isCore: true,
            provider: self::class,
        ));
    }
}
