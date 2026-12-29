<?php

declare(strict_types=1);

namespace Novera\Commerce\Payments;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Novera\Commerce\Payments\Models\Wallet;
use Novera\Commerce\Payments\Models\WalletTransaction;
use RuntimeException;

final class WalletDbLedger
{
    public function balance(int $customerId): int
    {
        return (int) (Wallet::query()->where('customer_id', $customerId)->value('balance_rial') ?? 0);
    }

    public function credit(int $customerId, int $amountRial, string $referenceKey, ?string $description = null): int
    {
        if ($amountRial <= 0) {
            throw new InvalidArgumentException('Credit amount must be positive.');
        }

        return $this->mutate($customerId, 'credit', $amountRial, $referenceKey, $description);
    }

    public function debit(int $customerId, int $amountRial, string $referenceKey, ?string $description = null): int
    {
        if ($amountRial <= 0) {
            throw new InvalidArgumentException('Debit amount must be positive.');
        }

        return $this->mutate($customerId, 'debit', $amountRial, $referenceKey, $description);
    }

    private function mutate(int $customerId, string $type, int $amountRial, string $referenceKey, ?string $description): int
    {
        return DB::transaction(function () use ($customerId, $type, $amountRial, $referenceKey, $description): int {
            $existing = WalletTransaction::query()
                ->where('reference_key', $referenceKey)
                ->first();

            if ($existing !== null) {
                return (int) $existing->balance_after_rial;
            }

            $wallet = Wallet::query()
                ->where('customer_id', $customerId)
                ->lockForUpdate()
                ->first();

            if ($wallet === null) {
                $wallet = Wallet::query()->create([
                    'customer_id' => $customerId,
                    'balance_rial' => 0,
                ]);
                $wallet = Wallet::query()->whereKey($wallet->id)->lockForUpdate()->firstOrFail();
            }

            $current = (int) $wallet->balance_rial;
            $next = $type === 'credit' ? $current + $amountRial : $current - $amountRial;

            if ($next < 0) {
                throw new RuntimeException('Insufficient wallet balance.');
            }

            $wallet->balance_rial = $next;
            $wallet->save();

            WalletTransaction::query()->create([
                'wallet_id' => $wallet->id,
                'type' => $type,
                'amount_rial' => $amountRial,
                'balance_after_rial' => $next,
                'reference_key' => $referenceKey,
                'description' => $description,
            ]);

            return $next;
        });
    }
}
