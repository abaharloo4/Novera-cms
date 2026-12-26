<?php

declare(strict_types=1);

use App\Plugins\Registries\ExtensionRegistry;

return static function (ExtensionRegistry $registry, string $pluginId): void {
    $registry->registerExtension('routes', 'acme.ping', ['uri' => '/acme/ping'], $pluginId);
    $registry->registerExtension('admin_nav', 'acme.menu', ['label' => 'نمونه'], $pluginId);
    $registry->registerExtension('blocks', 'acme.card', ['label' => 'کارت نمونه'], $pluginId);
    $registry->registerExtension('permissions', 'acme.manage', ['label' => 'مدیریت نمونه'], $pluginId);
    $registry->registerExtension('template_slots', 'storefront.after_header', ['view' => 'sample::banner'], $pluginId);
};
