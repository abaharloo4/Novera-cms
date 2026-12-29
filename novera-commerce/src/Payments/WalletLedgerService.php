<?php

declare(strict_types=1);

namespace Novera\Commerce\Payments;

use DomainException;
use InvalidArgumentException;

final class WalletLedgerService
{
    /**
     * Append a credit entry to the immutable wallet ledger.
     *
     * @param  list<array{type: string, amount: int, reason: string, reference: string, balance_after: int}>  $ledger
     * @return list<array{type: string, amount: int, reason: string, reference: string, balance_after: int}>
     */
    public function credit(array $ledger, int $amount, string $reason, string $reference): array
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Credit amount must be positive.');
        }

        $nextBalance = $this->balance($ledger) + $amount;
        $ledger[] = [
            'type' => 'credit',
            'amount' => $amount,
            'reason' => $reason,
            'reference' => $reference,
            'balance_after' => $nextBalance,
        ];

        return $ledger;
    }

    /**
     * Append a debit entry preventing negative wallet balances.
     *
     * @param  list<array{type: string, amount: int, reason: string, reference: string, balance_after: int}>  $ledger
     * @return list<array{type: string, amount: int, reason: string, reference: string, balance_after: int}>
     */
    public function debit(array $ledger, int $amount, string $reason, string $reference): array
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Debit amount must be positive.');
        }

        $current = $this->balance($ledger);
        if ($amount > $current) {
            throw new DomainException('Insufficient wallet balance.');
        }

        $ledger[] = [
            'type' => 'debit',
            'amount' => $amount,
            'reason' => $reason,
            'reference' => $reference,
            'balance_after' => $current - $amount,
        ];

        return $ledger;
    }

    /**
     * Rebuild authoritative wallet balance directly from append-only ledger entries.
     *
     * @param  list<array{type: string, amount: int, reason: string, reference: string, balance_after: int}>  $ledger
     */
    public function balance(array $ledger): int
    {
        $total = 0;
        foreach ($ledger as $entry) {
            $total += $entry['type'] === 'credit' ? $entry['amount'] : -$entry['amount'];
        }

        return $total;
    }
}
