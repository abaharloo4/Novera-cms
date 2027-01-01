<?php

declare(strict_types=1);

namespace App\PageBuilder;

use App\Core\Contracts\HookBusInterface;
use App\Core\Contracts\ModuleManifest;
use App\Core\Contracts\ModuleRegistryInterface;
use App\PageBuilder\Domain\BlockRegistry;
use App\PageBuilder\Domain\FormSlotRenderer;
use Illuminate\Support\ServiceProvider;

final class PageBuilderServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(BlockRegistry::class, static fn (): BlockRegistry => new BlockRegistry);
        $this->app->singleton(FormSlotRenderer::class, static fn (): FormSlotRenderer => new FormSlotRenderer);
    }

    public function boot(
        ModuleRegistryInterface $registry,
        HookBusInterface $hooks,
        FormSlotRenderer $formRenderer,
    ): void {
        $registry->register(new ModuleManifest(
            id: 'novera.page_builder',
            name: 'Novera Page Builder (Free Core)',
            version: '0.1.0',
            dependencies: ['novera.core', 'novera.themes', 'novera.plugins'],
            isCore: true,
            provider: self::class,
        ));

        $hooks->addFilter(
            'builder.render.slot',
            static function (mixed $html, mixed ...$args) use ($formRenderer): mixed {
                if (! is_string($html)) {
                    return $html;
                }
                $slotId = is_string($args[0] ?? null) ? $args[0] : '';
                /** @var array<string, mixed> $slotMeta */
                $slotMeta = is_array($args[1] ?? null) ? $args[1] : [];
                /** @var array<string, mixed> $context */
                $context = is_array($args[2] ?? null) ? $args[2] : [];

                return $formRenderer->render($html, $slotId, $slotMeta, $context);
            },
            priority: 10,
            source: 'novera.page_builder',
        );
    }
}
