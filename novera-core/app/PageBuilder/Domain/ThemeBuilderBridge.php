<?php

declare(strict_types=1);

namespace App\PageBuilder\Domain;

use App\Plugins\Registries\ExtensionRegistry;

final class ThemeBuilderBridge
{
    public const string EXTENSION_KEY = 'novera.builder-pro.theme-builder';

    public function __construct(
        private readonly ExtensionRegistry $extensions,
    ) {}

    /**
     * Resolve the matching Theme Builder template using the registered Pro resolver extension.
     *
     * @param  list<array{id: string, template_type: string, priority: int, rules?: array<string, mixed>, include?: list<string>, exclude?: list<string>}>  $templates
     * @param  array<string, mixed>  $context
     * @return array{template_id: string|null, has_conflict: bool}
     */
    public function resolveTemplate(string $templateType, array $templates, array $context): array
    {
        $resolver = null;
        foreach ($this->extensions->all('templates') as $key => $entry) {
            if ($key === self::EXTENSION_KEY) {
                $resolver = is_array($entry) ? ($entry['definition'] ?? null) : $entry;
                break;
            }
        }

        if (! is_object($resolver) || ! method_exists($resolver, 'resolve')) {
            return ['template_id' => null, 'has_conflict' => false];
        }

        /** @var array{template_id?: string|null, has_conflict?: bool} $result */
        $result = $resolver->resolve($templates, $templateType, $context);

        return [
            'template_id' => is_string($result['template_id'] ?? null) ? $result['template_id'] : null,
            'has_conflict' => (bool) ($result['has_conflict'] ?? false),
        ];
    }
}
