<?php

declare(strict_types=1);

namespace App\Localization\Contracts;

interface TaxAuthorityProviderInterface
{
    public function id(): string;

    /**
     * @param  array<string, mixed>  $invoicePayload
     * @return array{submitted: bool, reference_id: string|null, status: string}
     */
    public function submitInvoice(array $invoicePayload): array;

    /**
     * @return array{reference_id: string, status: string}
     */
    public function inquireStatus(string $referenceId): array;
}
