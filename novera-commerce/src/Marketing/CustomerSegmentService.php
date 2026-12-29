<?php

declare(strict_types=1);

namespace Novera\Commerce\Marketing;

final class CustomerSegmentService
{
    /**
     * @param  list<array{id: int, city?: string, total_spent?: int, marketing_consent?: bool}>  $customers
     * @param  array{city?: string, min_spent?: int, require_consent?: bool}  $rules
     * @return list<array{id: int, city?: string, total_spent?: int, marketing_consent?: bool}>
     */
    public function filter(array $customers, array $rules): array
    {
        return array_values(array_filter($customers, static function (array $customer) use ($rules): bool {
            if (($rules['require_consent'] ?? false) === true && ($customer['marketing_consent'] ?? false) !== true) {
                return false;
            }
            if (isset($rules['city']) && ($customer['city'] ?? '') !== $rules['city']) {
                return false;
            }
            if (isset($rules['min_spent']) && ($customer['total_spent'] ?? 0) < $rules['min_spent']) {
                return false;
            }

            return true;
        }));
    }
}
