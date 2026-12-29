<?php

declare(strict_types=1);

namespace App\Support;

final class SupportTicketService
{
    /**
     * @return array{subject: string, priority: string, status: string, created_at: int, sla_due_at: int}
     */
    public function open(string $subject, string $priority = 'normal', ?int $createdAt = null, int $slaHours = 24): array
    {
        $now = $createdAt ?? time();

        return [
            'subject' => trim($subject),
            'priority' => $priority,
            'status' => 'open',
            'created_at' => $now,
            'sla_due_at' => $now + max(1, $slaHours) * 3600,
        ];
    }

    /**
     * @param  array{subject: string, priority: string, status: string, created_at: int, sla_due_at: int}  $ticket
     */
    public function isSlaBreached(array $ticket, ?int $now = null): bool
    {
        if (in_array($ticket['status'], ['resolved', 'closed'], true)) {
            return false;
        }

        return ($now ?? time()) > $ticket['sla_due_at'];
    }
}
