<?php

declare(strict_types=1);

namespace App\Notifications\Contracts;

interface NotificationChannelInterface
{
    public function name(): string;

    /**
     * @param  array<string, mixed>  $context
     */
    public function send(string $recipient, string $subject, string $body, array $context = []): bool;
}
