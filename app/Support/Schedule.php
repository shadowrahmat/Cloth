<?php

namespace App\Support;

use Carbon\Carbon;
use Throwable;

/** On/off windows for sections, slides and the announcement bar. Times are stored as UTC ISO strings. */
class Schedule
{
    public static function isLive(mixed $startsAt, mixed $endsAt, ?Carbon $now = null): bool
    {
        $now ??= now();
        $start = self::parse($startsAt);
        $end = self::parse($endsAt);

        return (! $start || $now->gte($start)) && (! $end || $now->lt($end));
    }

    public static function parse(mixed $value): ?Carbon
    {
        if ($value instanceof Carbon) {
            return $value;
        }
        if (! is_string($value) || trim($value) === '') {
            return null;
        }
        try {
            return Carbon::parse($value)->utc();
        } catch (Throwable) {
            return null;
        }
    }
}
