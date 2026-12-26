<?php

declare(strict_types=1);

namespace Novera\Commerce\Payments;

interface PaymentGatewayInterface
{
    public function id(): string;

    /**
     * @return list<string>
     */
    public function capabilities(): array;

    /**
     * @param  array<string, mixed>  $meta
     * @return array{authority: string, redirect_url: string}
     */
    public function createPayment(string $orderId, int $amountRial, string $callbackUrl, array $meta = []): array;

    /**
     * Server-to-server verification; must match expected amountRial exactly.
     *
     * @param  array<string, mixed>  $callbackParams
     * @return array{verified: bool, ref_id: string|null, amount_rial: int}
     */
    public function verifyPayment(string $authority, int $expectedAmountRial, array $callbackParams = []): array;
}
