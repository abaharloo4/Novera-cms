<?php

declare(strict_types=1);

namespace Novera\BuilderPro\Conditions;

/**
 * Server-side Display Conditions evaluator (nested AND / OR groups).
 * Hidden nodes are never emitted into the HTML response.
 */
final class DisplayConditionEvaluator
{
    /**
     * @param  array<string, mixed>  $conditions
     * @param  array<string, mixed>  $context
     */
    public function shouldRender(array $conditions, array $context): bool
    {
        if ($conditions === []) {
            return true;
        }

        if (isset($conditions['all']) && is_array($conditions['all'])) {
            foreach ($conditions['all'] as $rule) {
                if (is_array($rule)) {
                    /** @var array<string, mixed> $ruleMap */
                    $ruleMap = $rule;
                    if (! $this->evaluateRule($ruleMap, $context)) {
                        return false;
                    }
                }
            }

            return true;
        }

        if (isset($conditions['any']) && is_array($conditions['any'])) {
            foreach ($conditions['any'] as $rule) {
                if (is_array($rule)) {
                    /** @var array<string, mixed> $ruleMap */
                    $ruleMap = $rule;
                    if ($this->evaluateRule($ruleMap, $context)) {
                        return true;
                    }
                }
            }

            return false;
        }

        return $this->evaluateRule($conditions, $context);
    }

    /**
     * @param  array<string, mixed>  $rule
     * @param  array<string, mixed>  $context
     */
    private function evaluateRule(array $rule, array $context): bool
    {
        if (isset($rule['all']) || isset($rule['any'])) {
            return $this->shouldRender($rule, $context);
        }

        $type = is_string($rule['type'] ?? null) ? $rule['type'] : '';
        $expected = $rule['value'] ?? null;

        return match ($type) {
            'authenticated' => (bool) ($context['authenticated'] ?? false) === (bool) $expected,
            'role' => is_array($context['roles'] ?? null) && in_array($expected, $context['roles'], true),
            'locale' => ($context['locale'] ?? 'fa') === $expected,
            'utm_source' => ($context['utm_source'] ?? null) === $expected,
            'date_between' => $this->evaluateDateRange($rule, $context),
            default => false,
        };
    }

    /**
     * @param  array<string, mixed>  $rule
     * @param  array<string, mixed>  $context
     */
    private function evaluateDateRange(array $rule, array $context): bool
    {
        $now = is_int($context['timestamp'] ?? null) ? $context['timestamp'] : time();
        $start = is_int($rule['start'] ?? null) ? $rule['start'] : null;
        $end = is_int($rule['end'] ?? null) ? $rule['end'] : null;

        if ($start !== null && $now < $start) {
            return false;
        }

        return ! ($end !== null && $now > $end);
    }
}
