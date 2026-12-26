<?php

declare(strict_types=1);

namespace Novera\Commerce\Payments\Gateways;

use Closure;
use InvalidArgumentException;
use Novera\Commerce\Payments\PaymentGatewayInterface;
use RuntimeException;

final class ZarinpalGateway implements PaymentGatewayInterface
{
    /** @var (Closure(string, array<string, mixed>): array<string, mixed>)|null */
    private readonly ?Closure $httpPost;

    /**
     * @param  (callable(string, array<string, mixed>): array<string, mixed>)|null  $httpPost
     */
    public function __construct(
        private readonly string $merchantId,
        private readonly bool $sandbox = false,
        ?callable $httpPost = null,
    ) {
        $this->httpPost = $httpPost !== null ? $httpPost(...) : null;
    }

    public function id(): string
    {
        return 'zarinpal';
    }

    /**
     * @return list<string>
     */
    public function capabilities(): array
    {
        return ['redirect', 'verify'];
    }

    /**
     * @param  array<string, mixed>  $meta
     * @return array{authority: string, redirect_url: string}
     */
    public function createPayment(string $orderId, int $amountRial, string $callbackUrl, array $meta = []): array
    {
        if ($this->merchantId === '') {
            throw new InvalidArgumentException('Zarinpal merchant ID is required.');
        }

        if ($amountRial <= 0) {
            throw new InvalidArgumentException('Payment amount must be greater than zero.');
        }

        $payload = [
            'merchant_id' => $this->merchantId,
            'amount' => $amountRial,
            'currency' => 'IRR',
            'callback_url' => $callbackUrl,
            'description' => is_string($meta['description'] ?? null) && $meta['description'] !== ''
                ? $meta['description']
                : "Order {$orderId}",
        ];

        if (is_array($meta['metadata'] ?? null)) {
            $payload['metadata'] = $meta['metadata'];
        }

        $response = $this->postJson($this->endpoint('request.json'), $payload);
        $data = is_array($response['data'] ?? null) ? $response['data'] : [];
        $code = $data['code'] ?? null;
        $authority = $data['authority'] ?? null;

        if ($code !== 100 || ! is_string($authority) || $authority === '') {
            $message = is_array($response['errors'] ?? null) && is_string($response['errors']['message'] ?? null)
                ? $response['errors']['message']
                : 'Zarinpal payment request failed.';

            throw new RuntimeException($message);
        }

        return [
            'authority' => $authority,
            'redirect_url' => $this->startPayUrl($authority),
        ];
    }

    /**
     * Server-to-server verification; never trusts callback Status alone.
     *
     * @param  array<string, mixed>  $callbackParams
     * @return array{verified: bool, ref_id: string|null, amount_rial: int}
     */
    public function verifyPayment(string $authority, int $expectedAmountRial, array $callbackParams = []): array
    {
        if ($this->merchantId === '' || $authority === '' || $expectedAmountRial <= 0) {
            return ['verified' => false, 'ref_id' => null, 'amount_rial' => 0];
        }

        $response = $this->postJson($this->endpoint('verify.json'), [
            'merchant_id' => $this->merchantId,
            'amount' => $expectedAmountRial,
            'authority' => $authority,
        ]);

        $data = is_array($response['data'] ?? null) ? $response['data'] : [];
        $code = $data['code'] ?? null;

        if ($code !== 100 && $code !== 101) {
            return ['verified' => false, 'ref_id' => null, 'amount_rial' => 0];
        }

        if (array_key_exists('amount', $data)) {
            $reportedAmount = $data['amount'];
            if (! is_int($reportedAmount) || $reportedAmount !== $expectedAmountRial) {
                return [
                    'verified' => false,
                    'ref_id' => null,
                    'amount_rial' => is_int($reportedAmount) ? $reportedAmount : 0,
                ];
            }
        }

        $refId = $data['ref_id'] ?? null;
        if ((! is_int($refId) && ! is_string($refId)) || (string) $refId === '') {
            return ['verified' => false, 'ref_id' => null, 'amount_rial' => 0];
        }

        return [
            'verified' => true,
            'ref_id' => (string) $refId,
            'amount_rial' => $expectedAmountRial,
        ];
    }

    private function endpoint(string $path): string
    {
        $base = $this->sandbox
            ? 'https://sandbox.zarinpal.com/pg/v4/payment/'
            : 'https://payment.zarinpal.com/pg/v4/payment/';

        return $base.$path;
    }

    private function startPayUrl(string $authority): string
    {
        $base = $this->sandbox
            ? 'https://sandbox.zarinpal.com/pg/StartPay/'
            : 'https://payment.zarinpal.com/pg/StartPay/';

        return $base.$authority;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function postJson(string $url, array $payload): array
    {
        if ($this->httpPost !== null) {
            $result = ($this->httpPost)($url, $payload);

            return is_array($result) ? $result : [];
        }

        $body = json_encode($payload, JSON_THROW_ON_ERROR);
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\nAccept: application/json\r\n",
                'content' => $body,
                'timeout' => 15,
                'ignore_errors' => true,
            ],
        ]);

        $raw = @file_get_contents($url, false, $context);
        if ($raw === false) {
            throw new RuntimeException('Failed to communicate with Zarinpal.');
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            throw new RuntimeException('Invalid JSON response from Zarinpal.');
        }

        return $decoded;
    }
}
