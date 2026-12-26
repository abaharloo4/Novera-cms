<?php

declare(strict_types=1);

namespace Novera\BuilderPro\ThemeBuilder;

final class TemplateAssignmentResolver
{
    /**
     * Match the highest-priority Theme Builder template for a target context
     * (e.g. single portfolio vs. single post vs. global fallback).
     *
     * @param  list<array{id: string, template_type: string, priority: int, rules: array<string, mixed>}>  $templates
     * @param  array<string, mixed>  $context
     * @return array{template_id: string|null, has_conflict: bool}
     */
    public function resolve(array $templates, string $templateType, array $context): array
    {
        $matched = [];

        foreach ($templates as $tpl) {
            if ($tpl['template_type'] !== $templateType) {
                continue;
            }

            if ($this->matchesRules($tpl['rules'], $context)) {
                $matched[] = $tpl;
            }
        }

        if ($matched === []) {
            return ['template_id' => null, 'has_conflict' => false];
        }

        usort($matched, static fn (array $a, array $b): int => $b['priority'] <=> $a['priority']);

        $topPriority = $matched[0]['priority'];
        $hasConflict = count($matched) > 1 && $matched[1]['priority'] === $topPriority;

        return [
            'template_id' => $matched[0]['id'],
            'has_conflict' => $hasConflict,
        ];
    }

    /**
     * @param  array<string, mixed>  $rules
     * @param  array<string, mixed>  $context
     */
    private function matchesRules(array $rules, array $context): bool
    {
        foreach ($rules as $key => $expected) {
            if (($context[$key] ?? null) !== $expected) {
                return false;
            }
        }

        return true;
    }
}
