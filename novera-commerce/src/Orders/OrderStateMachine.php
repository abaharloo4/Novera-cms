<?php

declare(strict_types=1);

namespace Novera\Commerce\Orders;

use InvalidArgumentException;

/**
 * 3-axis independent Order State Machine (D-11):
 * order_status, payment_status, fulfillment_status.
 */
final class OrderStateMachine
{
    /** @var array<string, list<string>> */
    private const ORDER_TRANSITIONS = [
        'pending_payment' => ['processing', 'on_hold', 'cancelled'],
        'on_hold' => ['processing', 'cancelled'],
        'processing' => ['ready_to_ship', 'cancelled', 'refunded', 'partially_refunded'],
        'ready_to_ship' => ['shipped', 'cancelled'],
        'shipped' => ['completed', 'refunded', 'partially_refunded'],
        'completed' => ['refunded', 'partially_refunded'],
        'partially_refunded' => ['refunded'],
        'cancelled' => [],
        'refunded' => [],
    ];

    /** @var array<string, list<string>> */
    private const PAYMENT_TRANSITIONS = [
        'unpaid' => ['pending_verification', 'paid', 'failed', 'partially_paid'],
        'pending_verification' => ['paid', 'failed'],
        'failed' => ['pending_verification', 'paid'],
        'partially_paid' => ['paid', 'refunded', 'partially_refunded'],
        'paid' => ['refunded', 'partially_refunded'],
        'partially_refunded' => ['refunded'],
        'refunded' => [],
    ];

    /** @var array<string, list<string>> */
    private const FULFILLMENT_TRANSITIONS = [
        'unfulfilled' => ['partially_fulfilled', 'fulfilled'],
        'partially_fulfilled' => ['fulfilled', 'returned'],
        'fulfilled' => ['returned'],
        'returned' => [],
    ];

    public static function canTransition(string $axis, string $from, string $to): bool
    {
        try {
            self::assertTransition($axis, $from, $to);

            return true;
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    public static function assertTransition(string $axis, string $from, string $to): void
    {
        $matrix = match ($axis) {
            'order' => self::ORDER_TRANSITIONS,
            'payment' => self::PAYMENT_TRANSITIONS,
            'fulfillment' => self::FULFILLMENT_TRANSITIONS,
            default => throw new InvalidArgumentException("Unknown order state axis [{$axis}]."),
        };

        $allowed = $matrix[$from] ?? [];

        if (! in_array($to, $allowed, true)) {
            throw new InvalidArgumentException("Illegal {$axis} transition from [{$from}] to [{$to}].");
        }
    }
}
