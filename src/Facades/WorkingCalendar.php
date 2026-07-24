<?php

declare(strict_types=1);

namespace Zaki\WorkingCalendar\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \Zaki\WorkingCalendar\Data\WorkingDayStatus today(?string $countryCode = null, ?string $subdivision = null, ?string $timezone = null)
 * @method static \Zaki\WorkingCalendar\Data\WorkingDayStatus inspect(\DateTimeInterface|string|null $date = null, ?string $countryCode = null, ?string $subdivision = null, ?string $timezone = null)
 * @method static bool isHoliday(\DateTimeInterface|string|null $date = null, ?string $countryCode = null, ?string $subdivision = null, ?string $timezone = null)
 * @method static bool isWeekend(\DateTimeInterface|string|null $date = null, ?string $countryCode = null, ?string $timezone = null)
 * @method static bool isWorkingDay(\DateTimeInterface|string|null $date = null, ?string $countryCode = null, ?string $subdivision = null, ?string $timezone = null)
 * @method static \Carbon\CarbonImmutable previousWorkingDay(\DateTimeInterface|string|null $date = null, ?string $countryCode = null, ?string $subdivision = null, bool $includeCurrent = false, ?string $timezone = null)
 * @method static \Carbon\CarbonImmutable nextWorkingDay(\DateTimeInterface|string|null $date = null, ?string $countryCode = null, ?string $subdivision = null, bool $includeCurrent = false, ?string $timezone = null)
 * @method static array nearestWorkingDays(\DateTimeInterface|string|null $date = null, ?string $countryCode = null, ?string $subdivision = null, ?string $timezone = null)
 * @method static \Carbon\CarbonImmutable addWorkingDays(\DateTimeInterface|string $date, int $days, ?string $countryCode = null, ?string $subdivision = null, ?string $timezone = null)
 *
 * @see \Zaki\WorkingCalendar\WorkingCalendar
 */
final class WorkingCalendar extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Zaki\WorkingCalendar\WorkingCalendar::class;
    }
}
