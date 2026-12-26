<?php

declare(strict_types=1);

namespace Novera\Commerce\Payments\Gateways;

use InvalidArgumentException;
use Novera\Commerce\Payments\PaymentGatewayInterface;

final class CardToCardGateway implements PaymentGatewayInterface
{
    public function __construct(
        private readonly string $cardNumber = '',
        private readonly string $accountHolder = '',
        private readonly string $bankName = '',
    ) {}

    public function id(): string
    {
        return 'card_to_card';
    }

    /**
     * @return list<string>
     */
    public function capabilities(): array
    {
        return ['manual', 'receipt_upload'];
    }

    /**
     * @param  array<string, mixed>  $meta
     * @return array{authority: string, redirect_url: string}
     */
    public function createPayment(string $orderId, int $amountRial, string $callbackUrl, array $meta = []): array
    {
        if ($amountRial <= 0) {
            throw new InvalidArgumentException('Payment amount must be greater than zero.');
        }

        return [
            'authority' => 'CTC-'.strtoupper(bin2hex(random_bytes(8))),
            'redirect_url' => $callbackUrl,
        ];
    }

    /**
     * Card-to-card payments always require manual admin confirmation.
     *
     * @param  array<string, mixed>  $callbackParams
     * @return array{verified: bool, ref_id: string|null, amount_rial: int}
     */
    public function verifyPayment(string $authority, int $expectedAmountRial, array $callbackParams = []): array
    {
        return [
            'verified' => false,
            'ref_id' => null,
            'amount_rial' => 0,
        ];
    }

    /**
     * @return array{card_number: string, account_holder: string, bank_name: string}
     */
    public function cardDetails(): array
    {
        return [
            'card_number' => $this->cardNumber,
            'account_holder' => $this->accountHolder,
            'bank_name' => $this->bankName,
        ];
    }
}
