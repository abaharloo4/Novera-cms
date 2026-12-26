<?php

declare(strict_types=1);

namespace Novera\Commerce\Payments;

use RuntimeException;

/**
 * Append-only Wallet Ledger (D-19): balance is always derived from the ledger
 * and debits can never produce a negative balance.
 */
final class WalletLedger
{
    /** @var list<array{customer_id: string, direction: string, amount: int, reference: string, balance_after: int}> */
    private array $entries = [];

    public function balance(string $customerId): int
    {
        $total = 0;
        foreach ($this->entries as $entry) {
            if ($entry['customer_id'] !== $customerId) {
                continue;
            }
            $total += $entry['direction'] === 'credit' ? $entry['amount'] : -$entry['amount'];
        }

        return $total;
    }

    public function credit(string $customerId, int $amountRial, string $reference): int
    {
        if ($amountRial <= 0) {
            throw new RuntimeException('Credit amount must be positive.');
        }

        $nextBalance = $this->balance($customerId) + $amountRial;
        $this->entries[] = [
            'customer_id' => $customerId,
            'direction' => 'credit',
            'amount' => $amountRial,
            'reference' => $reference,
            'balance_after' => $nextBalance,
        ];

        return $nextBalance;
    }

    public function debit(string $customerId, int $amountRial, string $reference): int
    {
        if ($amountRial <= 0) {
            throw new RuntimeException('Debit amount must be positive.');
        }

        $current = $this->balance($customerId);
        if ($current < $amountRial) {
            throw new RuntimeException('Insufficient wallet balance.');
        }

        $nextBalance = $current - $amountRial;
        $this->entries[] = [
            'customer_id' => $customerId,
            'direction' => 'debit',
            'amount' => $amountRial,
            'reference' => $reference,
            'balance_after' => $nextBalance,
        ];

        return $nextBalance;
    }

    /**
     * @return list<array{customer_id: string, direction: string, amount: int, reference: string, balance_after: int}>
     */
    public function entries(): array
    {
        return $this->entries;
    }
}
