<?php

use App\Content\ContentServiceProvider;
use App\Core\CoreServiceProvider;
use App\Localization\LocalizationServiceProvider;
use App\Media\MediaServiceProvider;
use App\PageBuilder\PageBuilderServiceProvider;
use App\Plugins\PluginsServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\SeoSearch\SeoSearchServiceProvider;
use App\Themes\ThemesServiceProvider;

return [
    AppServiceProvider::class,
    CoreServiceProvider::class,
    LocalizationServiceProvider::class,
    ContentServiceProvider::class,
    MediaServiceProvider::class,
    SeoSearchServiceProvider::class,
    ThemesServiceProvider::class,
    PluginsServiceProvider::class,
    PageBuilderServiceProvider::class,
    AdminPanelProvider::class,
];
