<?php

namespace App\Providers\Filament;

use App\Filament\Support\LocalAvatarProvider;
use App\Plugins\Registries\ExtensionRegistry;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('نوورا CMS')
            ->brandLogo(fn () => view('components.novera-logo', ['size' => 24, 'subtitle' => 'پنل مدیریت']))
            ->login()
            ->font('Estedad', url: asset('fonts/estedad/index.css'), provider: LocalFontProvider::class)
            ->defaultAvatarProvider(LocalAvatarProvider::class)
            ->colors([
                'primary' => Color::hex('#6658E8'),
                'gray' => Color::Slate,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->resources($this->pluginAdminResources())
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->navigationItems($this->pluginNavigationItems())
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }

    /**
     * @return list<NavigationItem>
     */
    private function pluginNavigationItems(): array
    {
        $items = [];
        try {
            $registry = app(ExtensionRegistry::class);
            foreach ($registry->all('admin_nav') as $entry) {
                $def = is_array($entry) ? ($entry['definition'] ?? null) : null;
                if (! is_array($def) || ! is_string($def['label'] ?? null) || ! is_string($def['url'] ?? null)) {
                    continue;
                }
                $nav = NavigationItem::make($def['label'])->url($def['url']);
                if (is_string($def['group'] ?? null)) {
                    $nav->group($def['group']);
                }
                if (is_string($def['icon'] ?? null)) {
                    $nav->icon($def['icon']);
                }
                $items[] = $nav;
            }
        } catch (\Throwable) {
            // Ignore during early discovery
        }

        return $items;
    }

    /**
     * @return list<class-string<\Filament\Resources\Resource>>
     */
    private function pluginAdminResources(): array
    {
        try {
            /** @var list<class-string<\Filament\Resources\Resource>> */
            return app(ExtensionRegistry::class)->pluginAdminResources();
        } catch (\Throwable) {
            return [];
        }
    }
}
