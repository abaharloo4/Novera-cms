<?php

declare(strict_types=1);

namespace Novera\BuilderPro\ThemeBuilder;

final class TemplateAssignmentResolver
{
    /**
     * Match the highest-priority and highest-specificity Theme Builder template
     * supporting both legacy `rules` arrays and Elementor-style `include`/`exclude` conditions.
     *
     * @param  list<array{id: string, template_type: string, priority: int, rules?: array<string, mixed>, include?: list<string>, exclude?: list<string>}>  $templates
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

            $specificity = $this->evaluateSpecificity($tpl, $context);
            if ($specificity === null) {
                continue;
            }

            $matched[] = [
                'id' => $tpl['id'],
                'priority' => $tpl['priority'],
                'specificity' => $specificity,
            ];
        }

        if ($matched === []) {
            return ['template_id' => null, 'has_conflict' => false];
        }

        usort($matched, static function (array $a, array $b): int {
            if ($a['priority'] !== $b['priority']) {
                return $b['priority'] <=> $a['priority'];
            }

            return $b['specificity'] <=> $a['specificity'];
        });

        $top = $matched[0];
        $hasConflict = count($matched) > 1
            && $matched[1]['priority'] === $top['priority']
            && $matched[1]['specificity'] === $top['specificity'];

        return [
            'template_id' => $top['id'],
            'has_conflict' => $hasConflict,
        ];
    }

    /**
     * @param  array{id: string, template_type: string, priority: int, rules?: array<string, mixed>, include?: list<string>, exclude?: list<string>}  $tpl
     * @param  array<string, mixed>  $context
     */
    private function evaluateSpecificity(array $tpl, array $context): ?int
    {
        if (isset($tpl['include']) || isset($tpl['exclude'])) {
            $excludes = $tpl['exclude'] ?? [];
            foreach ($excludes as $rule) {
                if ($this->matchCondition($rule, $context) !== null) {
                    return null;
                }
            }

            $includes = $tpl['include'] ?? [];
            $best = null;
            foreach ($includes as $rule) {
                $score = $this->matchCondition($rule, $context);
                if ($score !== null && ($best === null || $score > $best)) {
                    $best = $score;
                }
            }

            return $best;
        }

        $rules = $tpl['rules'] ?? [];
        if (! $this->matchesLegacyRules($rules, $context)) {
            return null;
        }

        return count($rules) * 10;
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function matchCondition(string $condition, array $context): ?int
    {
        $cond = trim($condition);
        if ($cond === 'entire_site') {
            return 10;
        }
        if ($cond === 'front_page') {
            return ($context['is_front_page'] ?? false) === true ? 40 : null;
        }
        if ($cond === 'is_archive') {
            return ($context['is_archive'] ?? false) === true ? 30 : null;
        }
        if ($cond === 'is_search') {
            return ($context['is_search'] ?? false) === true ? 45 : null;
        }
        if ($cond === 'is_404') {
            return ($context['is_404'] ?? false) === true ? 45 : null;
        }

        if (str_starts_with($cond, 'post_type:')) {
            $expected = substr($cond, 10);

            return ($context['post_type'] ?? null) === $expected ? 50 : null;
        }

        if (str_starts_with($cond, 'date:')) {
            $expected = substr($cond, 5);
            $dateVal = is_scalar($context['date'] ?? null) ? (string) $context['date'] : '';

            return ($dateVal !== '' && str_starts_with($dateVal, $expected)) ? 55 : null;
        }

        if (str_starts_with($cond, 'taxonomy:')) {
            $expected = substr($cond, 9);

            return ($context['taxonomy'] ?? null) === $expected ? 60 : null;
        }

        if (str_starts_with($cond, 'author:')) {
            $expected = substr($cond, 7);
            $authorId = is_scalar($context['author_id'] ?? null) ? (string) $context['author_id'] : '';
            $authorSlug = is_scalar($context['author_slug'] ?? null) ? (string) $context['author_slug'] : '';

            return ($authorId === $expected || $authorSlug === $expected) ? 65 : null;
        }

        if (str_starts_with($cond, 'term:')) {
            $expected = substr($cond, 5);
            $terms = is_array($context['terms'] ?? null) ? $context['terms'] : [];

            return in_array($expected, $terms, true) ? 70 : null;
        }

        if (str_starts_with($cond, 'singular:')) {
            $expected = substr($cond, 9);
            $slug = is_scalar($context['slug'] ?? null) ? (string) $context['slug'] : '';
            $id = is_scalar($context['id'] ?? null) ? (string) $context['id'] : '';

            return ($slug === $expected || $id === $expected) ? 100 : null;
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $rules
     * @param  array<string, mixed>  $context
     */
    private function matchesLegacyRules(array $rules, array $context): bool
    {
        foreach ($rules as $key => $expected) {
            if (($context[$key] ?? null) !== $expected) {
                return false;
            }
        }

        return true;
    }
}
