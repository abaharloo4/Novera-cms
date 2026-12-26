<?php

declare(strict_types=1);

namespace Novera\Commerce\Inventory;

use RuntimeException;

/**
 * Append-only Stock Movement Ledger & Atomic Reservation engine.
 */
final class InventoryLedger
{
    /** @var array<string, int> */
    private array $physical = [];

    /** @var array<string, array<string, array{qty: int, expires_at: int}>> */
    private array $reservations = [];

    /** @var list<array{sku: string, type: string, qty: int, reason: string, timestamp: int}> */
    private array $movements = [];

    public function stockIn(string $sku, int $qty, string $reason = 'purchase', ?int $now = null): void
    {
        if ($qty <= 0) {
            throw new RuntimeException('Stock-in quantity must be positive.');
        }

        $this->physical[$sku] = ($this->physical[$sku] ?? 0) + $qty;
        $this->recordMovement($sku, 'in', $qty, $reason, $now);
    }

    public function available(string $sku): int
    {
        $reserved = 0;
        foreach ($this->reservations[$sku] ?? [] as $res) {
            $reserved += $res['qty'];
        }

        return ($this->physical[$sku] ?? 0) - $reserved;
    }

    public function reserve(string $sku, string $orderId, int $qty, int $ttlSeconds = 900, ?int $now = null): bool
    {
        if ($qty <= 0) {
            return false;
        }

        if ($this->available($sku) < $qty) {
            return false;
        }

        $ts = $now ?? time();
        $this->reservations[$sku][$orderId] = [
            'qty' => $qty,
            'expires_at' => $ts + $ttlSeconds,
        ];
        $this->recordMovement($sku, 'reserve', $qty, "order:{$orderId}", $ts);

        return true;
    }

    public function releaseExpired(?int $now = null): int
    {
        $ts = $now ?? time();
        $released = 0;

        foreach ($this->reservations as $sku => $orderMap) {
            foreach ($orderMap as $orderId => $res) {
                if ($res['expires_at'] <= $ts) {
                    unset($this->reservations[$sku][$orderId]);
                    $this->recordMovement($sku, 'release', $res['qty'], "expired:{$orderId}", $ts);
                    $released++;
                }
            }
        }

        return $released;
    }

    /**
     * @return list<array{sku: string, type: string, qty: int, reason: string, timestamp: int}>
     */
    public function movements(): array
    {
        return $this->movements;
    }

    private function recordMovement(string $sku, string $type, int $qty, string $reason, ?int $now): void
    {
        $this->movements[] = [
            'sku' => $sku,
            'type' => $type,
            'qty' => $qty,
            'reason' => $reason,
            'timestamp' => $now ?? time(),
        ];
    }
}
