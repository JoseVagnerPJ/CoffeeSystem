<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use DateTimeZone;

class OperationalTime
{
    public static function zone(): string
    {
        static $zones;
        $zones ??= DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC);
        $browserZone = request()->cookie('browser_timezone');
        $clientZone = $browserZone ?? request()->header('X-Timezone');

        return in_array($clientZone, $zones, true)
            ? $clientZone
            : config('app.operational_timezone');
    }

    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::zone());
    }

    public static function local(DateTimeInterface $instant): CarbonImmutable
    {
        return CarbonImmutable::instance($instant)->setTimezone(self::zone());
    }

    public static function day(string $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date, self::zone())->startOfDay();
    }
}
