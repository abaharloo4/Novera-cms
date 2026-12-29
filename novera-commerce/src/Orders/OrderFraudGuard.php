<?php

declare(strict_types=1);

namespace Novera\Commerce\Orders;

final class OrderFraudGuard
{
    /**
     * @param  list<string>  $blacklistedMobiles
     */
    public function __construct(
        private readonly array $blacklistedMobiles = [],
        private readonly int $maxNewCustomerCodRial = 5_000_000,
    ) {}

    /**
     * @return array{allowed: bool, reason: string|null}
     */
    public function evaluate(string $mobile, string $paymentMethod, int $amountRial, bool $isNewCustomer): array
    {
        if (in_array(trim($mobile), $this->blacklistedMobiles, true)) {
            return ['allowed' => false, 'reason' => 'blacklisted'];
        }

        if ($paymentMethod === 'cod' && $isNewCustomer && $amountRial > $this->maxNewCustomerCodRial) {
            return ['allowed' => false, 'reason' => 'cod_limit_exceeded'];
        }

        return ['allowed' => true, 'reason' => null];
    }
}
