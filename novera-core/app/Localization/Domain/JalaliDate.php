<?php

declare(strict_types=1);

namespace App\Localization\Domain;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final readonly class JalaliDate
{
    public function __construct(
        public int $year,
        public int $month,
        public int $day,
        public int $hour = 0,
        public int $minute = 0,
        public int $second = 0,
    ) {}

    public static function fromCarbon(CarbonInterface $utcDate, string $timezone = 'Asia/Tehran'): self
    {
        $local = CarbonImmutable::instance($utcDate)->setTimezone($timezone);
        [$jy, $jm, $jd] = self::gregorianToJalali($local->year, $local->month, $local->day);

        return new self($jy, $jm, $jd, $local->hour, $local->minute, $local->second);
    }

    public function toUtcCarbon(string $timezone = 'Asia/Tehran'): CarbonImmutable
    {
        [$gy, $gm, $gd] = self::jalaliToGregorian($this->year, $this->month, $this->day);

        return CarbonImmutable::create($gy, $gm, $gd, $this->hour, $this->minute, $this->second, $timezone)
            ->setTimezone('UTC');
    }

    public function format(bool $persianDigits = false): string
    {
        $formatted = sprintf('%04d/%02d/%02d', $this->year, $this->month, $this->day);

        return $persianDigits ? PersianNormalizer::toPersianDigits($formatted) : $formatted;
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    public static function gregorianToJalali(int $gy, int $gm, int $gd): array
    {
        $gdm = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        $gy2 = $gm > 2 ? $gy + 1 : $gy;
        $days = 355666 + (365 * $gy) + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100) + intdiv($gy2 + 399, 400) + $gd + $gdm[$gm - 1];
        $jy = -1595 + (33 * intdiv($days, 12053));
        $days %= 12053;
        $jy += 4 * intdiv($days, 1461);
        $days %= 1461;

        if ($days > 365) {
            $jy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }

        if ($days < 186) {
            $jm = 1 + intdiv($days, 31);
            $jd = 1 + ($days % 31);
        } else {
            $jm = 7 + intdiv($days - 186, 30);
            $jd = 1 + (($days - 186) % 30);
        }

        return [$jy, $jm, $jd];
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    public static function jalaliToGregorian(int $jy, int $jm, int $jd): array
    {
        $jy += 1595;
        $days = -355668 + (365 * $jy) + (intdiv($jy, 33) * 8) + intdiv(($jy % 33) + 3, 4) + $jd + ($jm < 7 ? ($jm - 1) * 31 : (($jm - 7) * 30) + 186);
        $gy = 400 * intdiv($days, 146097);
        $days %= 146097;

        if ($days > 36524) {
            $gy += 100 * intdiv(--$days, 36524);
            $days %= 36524;
            if ($days >= 365) {
                $days++;
            }
        }

        $gy += 4 * intdiv($days, 1461);
        $days %= 1461;

        if ($days > 365) {
            $gy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }

        $gd = $days + 1;
        $isLeap = ($gy % 4 === 0 && $gy % 100 !== 0) || ($gy % 400 === 0);
        $salA = [0, 31, $isLeap ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];

        for ($gm = 1; $gm <= 12; $gm++) {
            if ($gd <= $salA[$gm]) {
                break;
            }
            $gd -= $salA[$gm];
        }

        return [$gy, $gm, $gd];
    }
}
