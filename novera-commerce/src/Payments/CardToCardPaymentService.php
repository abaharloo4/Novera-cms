<?php

declare(strict_types=1);

namespace Novera\Commerce\Payments;

use DomainException;

final class CardToCardPaymentService
{
    /**
     * @return array{order_id: string, amount: int, tracking_code: string, status: string, expires_at: int, reviewed_by: int|null}
     */
    public function createReceipt(string $orderId, int $amount, string $trackingCode, int $ttlSeconds = 3600): array
    {
        return [
            'order_id' => $orderId,
            'amount' => $amount,
            'tracking_code' => $trackingCode,
            'status' => 'pending_verification',
            'expires_at' => time() + $ttlSeconds,
            'reviewed_by' => null,
        ];
    }

    /**
     * @param  array{order_id: string, amount: int, tracking_code: string, status: string, expires_at: int, reviewed_by: int|null}  $receipt
     */
    public function isExpired(array $receipt): bool
    {
        return $receipt['expires_at'] <= time();
    }

    /**
     * @param  array{order_id: string, amount: int, tracking_code: string, status: string, expires_at: int, reviewed_by: int|null}  $receipt
     * @return array{order_id: string, amount: int, tracking_code: string, status: string, expires_at: int, reviewed_by: int|null}
     */
    public function approve(array $receipt, int $reviewerId): array
    {
        if ($this->isExpired($receipt)) {
            throw new DomainException('Card-to-card receipt has expired.');
        }

        $receipt['status'] = 'paid';
        $receipt['reviewed_by'] = $reviewerId;

        return $receipt;
    }

    /**
     * @param  array{order_id: string, amount: int, tracking_code: string, status: string, expires_at: int, reviewed_by: int|null}  $receipt
     * @return array{order_id: string, amount: int, tracking_code: string, status: string, expires_at: int, reviewed_by: int|null}
     */
    public function reject(array $receipt, int $reviewerId): array
    {
        $receipt['status'] = 'failed';
        $receipt['reviewed_by'] = $reviewerId;

        return $receipt;
    }
}
