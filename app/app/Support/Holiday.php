<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Whether the seasonal holiday theme (config/holiday.php) is showing.
 *
 * An explicit enabled=true/false wins. When it is null the theme is
 * automatic: active from the configured start month-day to the end
 * month-day inclusive — 12-01 to 01-06 by default, so the window wraps
 * over New Year — evaluated in Africa/Nairobi.
 */
final class Holiday
{
    public static function isActive(?DateTimeInterface $now = null): bool
    {
        $enabled = config('holiday.enabled');

        if ($enabled !== null) {
            return filter_var($enabled, FILTER_VALIDATE_BOOLEAN);
        }

        $today = $now !== null
            ? CarbonImmutable::instance($now)->setTimezone(NairobiTime::TIMEZONE)
            : CarbonImmutable::now(NairobiTime::TIMEZONE);

        $monthDay = $today->format('m-d');
        $starts = self::monthDay(config('holiday.starts'), '12-01');
        $ends = self::monthDay(config('holiday.ends'), '01-06');

        if ($starts <= $ends) {
            return $monthDay >= $starts && $monthDay <= $ends;
        }

        return $monthDay >= $starts || $monthDay <= $ends;
    }

    /**
     * A configured month-day, or the fallback when it is not a real
     * MM-DD date (e.g. 02-30), so a typo cannot break the public layout.
     */
    private static function monthDay(mixed $value, string $fallback): string
    {
        $value = trim((string) $value);

        if (preg_match('/^(\d{2})-(\d{2})$/', $value, $matches)
            && checkdate((int) $matches[1], (int) $matches[2], 2000)) {
            return $value;
        }

        return $fallback;
    }
}
