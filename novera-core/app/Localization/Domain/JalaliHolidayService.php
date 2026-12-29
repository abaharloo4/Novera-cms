<?php

declare(strict_types=1);

namespace App\Localization\Domain;

final class JalaliHolidayService
{
    /** @var list<string> */
    private const array FIXED_SOLAR_HOLIDAYS = [
        '01-01',
        '01-02',
        '01-03',
        '01-04',
        '01-12',
        '01-13',
        '03-14',
        '03-15',
        '11-22',
        '12-29',
    ];

    /**
     * @param  list<string>  $customHolidays  Full YYYY-MM-DD Jalali holiday dates
     */
    public function __construct(
        private readonly array $customHolidays = [],
    ) {}

    public function isHoliday(string $jalaliDate): bool
    {
        $normalized = trim($jalaliDate);
        if (in_array($normalized, $this->customHolidays, true)) {
            return true;
        }

        if (preg_match('/^\d{4}-(\d{2}-\d{2})$/', $normalized, $matches) === 1) {
            return in_array($matches[1], self::FIXED_SOLAR_HOLIDAYS, true);
        }

        return false;
    }
}
