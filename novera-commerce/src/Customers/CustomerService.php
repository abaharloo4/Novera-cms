<?php

declare(strict_types=1);

namespace Novera\Commerce\Customers;

use InvalidArgumentException;

final class CustomerService
{
    /** @var array<string, string> */
    private const array DIGIT_MAP = [
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
    ];

    public function normalizeMobile(string $raw): string
    {
        $ascii = strtr($raw, self::DIGIT_MAP);
        $digits = (string) preg_replace('/\D+/', '', $ascii);

        if (str_starts_with($digits, '0098')) {
            $digits = substr($digits, 4);
        } elseif (str_starts_with($digits, '98')) {
            $digits = substr($digits, 2);
        }

        if (strlen($digits) === 10 && str_starts_with($digits, '9')) {
            $digits = '0'.$digits;
        }

        if (preg_match('/^09\d{9}$/', $digits) !== 1) {
            throw new InvalidArgumentException("Invalid Iranian mobile number [{$raw}].");
        }

        return $digits;
    }

    /**
     * Anonymize personal data while keeping the record ID intact for historical order snapshots.
     *
     * @param  array<string, mixed>  $customer
     * @return array<string, mixed>
     */
    public function anonymize(array $customer): array
    {
        $id = is_scalar($customer['id'] ?? null) ? (string) $customer['id'] : '0';

        $customer['name'] = 'کاربر حذف‌شده';
        $customer['mobile'] = "deleted_{$id}";
        $customer['email'] = null;
        $customer['addresses'] = [];
        $customer['is_anonymized'] = true;

        return $customer;
    }

    /**
     * Merge a duplicate customer record into the primary customer record.
     *
     * @param  array<string, mixed>  $primary
     * @param  array<string, mixed>  $duplicate
     * @return array<string, mixed>
     */
    public function merge(array $primary, array $duplicate): array
    {
        $primaryOrders = is_array($primary['orders'] ?? null) ? $primary['orders'] : [];
        $dupOrders = is_array($duplicate['orders'] ?? null) ? $duplicate['orders'] : [];
        $primary['orders'] = array_values(array_unique(array_merge($primaryOrders, $dupOrders), SORT_REGULAR));

        $primaryAddresses = is_array($primary['addresses'] ?? null) ? $primary['addresses'] : [];
        $dupAddresses = is_array($duplicate['addresses'] ?? null) ? $duplicate['addresses'] : [];
        $primary['addresses'] = array_values(array_unique(array_merge($primaryAddresses, $dupAddresses), SORT_REGULAR));

        $mergedIds = is_array($primary['merged_ids'] ?? null) ? $primary['merged_ids'] : [];
        if (isset($duplicate['id'])) {
            $mergedIds[] = $duplicate['id'];
        }
        $primary['merged_ids'] = array_values(array_unique($mergedIds, SORT_REGULAR));

        return $primary;
    }
}
