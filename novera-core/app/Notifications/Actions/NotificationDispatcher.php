<?php

declare(strict_types=1);

namespace App\Notifications\Actions;

use Throwable;

final class NotificationDispatcher
{
    /**
     * @param  array<string, callable(string, string): bool>  $providers
     */
    public function __construct(
        private readonly array $providers,
    ) {}

    /**
     * @param  array<string, scalar>  $variables
     * @return array{sent: bool, provider: string|null, message: string}
     */
    public function sendWithFallback(string $recipient, string $template, array $variables = []): array
    {
        $message = $this->renderTemplate($template, $variables);

        foreach ($this->providers as $name => $sender) {
            try {
                if ($sender($recipient, $message) === true) {
                    return [
                        'sent' => true,
                        'provider' => $name,
                        'message' => $message,
                    ];
                }
            } catch (Throwable) {
                continue;
            }
        }

        return [
            'sent' => false,
            'provider' => null,
            'message' => $message,
        ];
    }

    /**
     * @param  array<string, scalar>  $variables
     */
    private function renderTemplate(string $template, array $variables): string
    {
        $replacements = [];
        foreach ($variables as $key => $value) {
            $replacements['{'.$key.'}'] = (string) $value;
        }

        return strtr($template, $replacements);
    }
}
