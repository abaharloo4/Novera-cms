<?php

declare(strict_types=1);

namespace App\Localization\Contracts;

interface MapProviderInterface
{
    public function id(): string;

    /**
     * @return array{lat: float, lng: float, formatted_address: string}|null
     */
    public function geocode(string $address): ?array;

    /**
     * @return array{formatted_address: string, province: string|null, city: string|null}|null
     */
    public function reverseGeocode(float $lat, float $lng): ?array;
}
