<?php

declare(strict_types=1);

namespace Novera\Commerce\Marketing;

final class AffiliateCommissionService
{
    /**
     * @return array{eligible: bool, commission: int, reason: string|null}
     */
    public function calculate(int $affiliateCustomerId, int $buyerCustomerId, int $orderTotal, int $percent): array
    {
        if ($affiliateCustomerId === $buyerCustomerId) {
            return ['eligible' => false, 'commission' => 0, 'reason' => 'self_referral'];
        }

        $safePercent = max(0, min(100, $percent));
        $commission = intdiv(max(0, $orderTotal) * $safePercent, 100);

        return ['eligible' => true, 'commission' => $commission, 'reason' => null];
    }
}
