<?php

declare(strict_types=1);

namespace Zaki\WorkingCalendar;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use InvalidArgumentException;
use Zaki\WorkingCalendar\Contracts\HolidayProvider;
use Zaki\WorkingCalendar\Data\Holiday;
use Zaki\WorkingCalendar\Data\WorkingDayStatus;
use Zaki\WorkingCalendar\Exceptions\WorkingDayNotFoundException;
use Zaki\WorkingCalendar\Support\WeekendResolver;

final class WorkingCalendar
{
    /**
     * @var array<string, list<Holiday>>
     */
    private array $holidayMemo = [];

    public function __construct(
        private readonly HolidayProvider $holidayProvider,
        private readonly WeekendResolver $weekendResolver,
        private readonly ConfigRepository $config,
    ) {
    }

    public function today(
        ?string $countryCode = null,
        ?string $subdivision = null,
        ?string $timezone = null,
    ): WorkingDayStatus {
        return $this->inspect(null, $countryCode, $subdivision, $timezone);
    }

    public function inspect(
        DateTimeInterface|string|null $date = null,
        ?string $countryCode = null,
        ?string $subdivision = null,
        ?string $timezone = null,
    ): WorkingDayStatus {
        $countryCode = $this->normalizeCountry($countryCode);
        $subdivision = $this->normalizeSubdivision($subdivision);
        $date = $this->normalizeDate($date, $timezone);

        $holidays = $this->holidaysOn($date, $countryCode, $subdivision);
        $isWeekend = $this->weekendResolver->isWeekend($date, $countryCode);
        $isForcedWorking = $this->isConfiguredDate(
            'forced_working_days',
            $date,
            $countryCode
        );
        $isForcedNonWorking = $this->isConfiguredDate(
            'forced_non_working_days',
            $date,
            $countryCode
        );

        $isWorkingDay = $isForcedWorking
            || (! $isForcedNonWorking && ! $isWeekend && $holidays === []);

        return new WorkingDayStatus(
            date: $date,
            countryCode: $countryCode,
            subdivision: $subdivision,
            isWorkingDay: $isWorkingDay,
            isWeekend: $isWeekend,
            isHoliday: $holidays !== [],
            isForcedWorkingDay: $isForcedWorking,
            isForcedNonWorkingDay: $isForcedNonWorking,
            holidays: $holidays,
            previousWorkingDay: $this->previousWorkingDay(
                $date,
                $countryCode,
                $subdivision,
                false,
                $timezone
            ),
            nextWorkingDay: $this->nextWorkingDay(
                $date,
                $countryCode,
                $subdivision,
                false,
                $timezone
            ),
        );
    }

    public function isHoliday(
        DateTimeInterface|string|null $date = null,
        ?string $countryCode = null,
        ?string $subdivision = null,
        ?string $timezone = null,
    ): bool {
        $countryCode = $this->normalizeCountry($countryCode);
        $date = $this->normalizeDate($date, $timezone);

        return $this->holidaysOn(
            $date,
            $countryCode,
            $this->normalizeSubdivision($subdivision)
        ) !== [];
    }

    public function isWeekend(
        DateTimeInterface|string|null $date = null,
        ?string $countryCode = null,
        ?string $timezone = null,
    ): bool {
        $countryCode = $this->normalizeCountry($countryCode);
        $date = $this->normalizeDate($date, $timezone);

        return $this->weekendResolver->isWeekend($date, $countryCode);
    }

    public function isWorkingDay(
        DateTimeInterface|string|null $date = null,
        ?string $countryCode = null,
        ?string $subdivision = null,
        ?string $timezone = null,
    ): bool {
        $countryCode = $this->normalizeCountry($countryCode);
        $subdivision = $this->normalizeSubdivision($subdivision);
        $date = $this->normalizeDate($date, $timezone);

        if ($this->isConfiguredDate('forced_working_days', $date, $countryCode)) {
            return true;
        }

        if ($this->isConfiguredDate('forced_non_working_days', $date, $countryCode)) {
            return false;
        }

        return ! $this->weekendResolver->isWeekend($date, $countryCode)
            && $this->holidaysOn($date, $countryCode, $subdivision) === [];
    }

    public function previousWorkingDay(
        DateTimeInterface|string|null $date = null,
        ?string $countryCode = null,
        ?string $subdivision = null,
        bool $includeCurrent = false,
        ?string $timezone = null,
    ): CarbonImmutable {
        return $this->findWorkingDay(
            direction: -1,
            date: $date,
            countryCode: $countryCode,
            subdivision: $subdivision,
            includeCurrent: $includeCurrent,
            timezone: $timezone,
        );
    }

    public function nextWorkingDay(
        DateTimeInterface|string|null $date = null,
        ?string $countryCode = null,
        ?string $subdivision = null,
        bool $includeCurrent = false,
        ?string $timezone = null,
    ): CarbonImmutable {
        return $this->findWorkingDay(
            direction: 1,
            date: $date,
            countryCode: $countryCode,
            subdivision: $subdivision,
            includeCurrent: $includeCurrent,
            timezone: $timezone,
        );
    }

    /**
     * @return array{before:CarbonImmutable, after:CarbonImmutable}
     */
    public function nearestWorkingDays(
        DateTimeInterface|string|null $date = null,
        ?string $countryCode = null,
        ?string $subdivision = null,
        ?string $timezone = null,
    ): array {
        return [
            'before' => $this->previousWorkingDay(
                $date,
                $countryCode,
                $subdivision,
                false,
                $timezone
            ),
            'after' => $this->nextWorkingDay(
                $date,
                $countryCode,
                $subdivision,
                false,
                $timezone
            ),
        ];
    }

    public function addWorkingDays(
        DateTimeInterface|string $date,
        int $days,
        ?string $countryCode = null,
        ?string $subdivision = null,
        ?string $timezone = null,
    ): CarbonImmutable {
        if ($days === 0) {
            return $this->normalizeDate($date, $timezone);
        }

        $countryCode = $this->normalizeCountry($countryCode);
        $subdivision = $this->normalizeSubdivision($subdivision);
        $cursor = $this->normalizeDate($date, $timezone);
        $direction = $days > 0 ? 1 : -1;
        $remaining = abs($days);

        while ($remaining > 0) {
            $cursor = $cursor->addDays($direction);

            if ($this->isWorkingDay($cursor, $countryCode, $subdivision, $timezone)) {
                $remaining--;
            }
        }

        return $cursor;
    }

    /**
     * @return list<Holiday>
     */
    public function holidaysForYear(
        int $year,
        ?string $countryCode = null,
        ?string $subdivision = null,
    ): array {
        $countryCode = $this->normalizeCountry($countryCode);
        $subdivision = $this->normalizeSubdivision($subdivision);
        $memoKey = "{$countryCode}:".($subdivision ?? 'global').":{$year}";

        if (array_key_exists($memoKey, $this->holidayMemo)) {
            return $this->holidayMemo[$memoKey];
        }

        $holidays = $this->holidayProvider->holidays(
            $year,
            $countryCode,
            $subdivision
        );

        foreach ($this->customHolidays($countryCode, $year, $subdivision) as $holiday) {
            $holidays[] = $holiday;
        }

        $unique = [];

        foreach ($holidays as $holiday) {
            $key = $holiday->date->toDateString().'|'.$holiday->name;
            $unique[$key] = $holiday;
        }

        usort(
            $unique,
            static fn (Holiday $left, Holiday $right): int =>
                $left->date->compare($right->date)
        );

        return $this->holidayMemo[$memoKey] = array_values($unique);
    }

    /**
     * @return list<Holiday>
     */
    private function holidaysOn(
        CarbonImmutable $date,
        string $countryCode,
        ?string $subdivision,
    ): array {
        return array_values(array_filter(
            $this->holidaysForYear($date->year, $countryCode, $subdivision),
            static fn (Holiday $holiday): bool => $holiday->date->isSameDay($date)
        ));
    }

    private function findWorkingDay(
        int $direction,
        DateTimeInterface|string|null $date,
        ?string $countryCode,
        ?string $subdivision,
        bool $includeCurrent,
        ?string $timezone,
    ): CarbonImmutable {
        $countryCode = $this->normalizeCountry($countryCode);
        $subdivision = $this->normalizeSubdivision($subdivision);
        $cursor = $this->normalizeDate($date, $timezone);

        if (
            $includeCurrent
            && $this->isWorkingDay($cursor, $countryCode, $subdivision, $timezone)
        ) {
            return $cursor;
        }

        $limit = max(
            1,
            (int) $this->config->get('working-calendar.max_search_days', 370)
        );

        for ($i = 0; $i < $limit; $i++) {
            $cursor = $cursor->addDays($direction);

            if ($this->isWorkingDay($cursor, $countryCode, $subdivision, $timezone)) {
                return $cursor;
            }
        }

        throw new WorkingDayNotFoundException(
            "No working day found within {$limit} days of the supplied date."
        );
    }

    private function normalizeDate(
        DateTimeInterface|string|null $date,
        ?string $timezone,
    ): CarbonImmutable {
        $timezone ??= (string) $this->config->get(
            'working-calendar.default_timezone',
            'UTC'
        );

        if ($date === null) {
            return CarbonImmutable::now($timezone)->startOfDay();
        }

        if ($date instanceof DateTimeInterface) {
            return CarbonImmutable::instance($date)
                ->setTimezone($timezone)
                ->startOfDay();
        }

        return CarbonImmutable::parse($date, $timezone)->startOfDay();
    }

    private function normalizeCountry(?string $countryCode): string
    {
        $countryCode = strtoupper($countryCode ?: (string) $this->config->get(
            'working-calendar.default_country',
            'TR'
        ));

        if (! preg_match('/^[A-Z]{2}$/', $countryCode)) {
            throw new InvalidArgumentException(
                'Country code must be an ISO 3166-1 alpha-2 code such as TR, US, or DE.'
            );
        }

        return $countryCode;
    }

    private function normalizeSubdivision(?string $subdivision): ?string
    {
        if ($subdivision === null || trim($subdivision) === '') {
            return null;
        }

        return strtoupper(trim($subdivision));
    }

    private function isConfiguredDate(
        string $configKey,
        CarbonImmutable $date,
        string $countryCode,
    ): bool {
        $countryDates = (array) $this->config->get(
            "working-calendar.{$configKey}.{$countryCode}",
            []
        );
        $globalDates = (array) $this->config->get(
            "working-calendar.{$configKey}.*",
            []
        );

        return in_array(
            $date->toDateString(),
            array_merge($globalDates, $countryDates),
            true
        );
    }

    /**
     * @return list<Holiday>
     */
    private function customHolidays(
        string $countryCode,
        int $year,
        ?string $subdivision,
    ): array {
        $rows = (array) $this->config->get(
            "working-calendar.custom_holidays.{$countryCode}",
            []
        );
        $holidays = [];

        foreach ($rows as $row) {
            if (! is_array($row) || ! isset($row['date'])) {
                continue;
            }

            $holiday = Holiday::fromArray($row, $countryCode, 'custom');

            if ($holiday->date->year !== $year) {
                continue;
            }

            if (
                $subdivision !== null
                && ! $holiday->global
                && ! in_array($subdivision, $holiday->subdivisions, true)
            ) {
                continue;
            }

            $holidays[] = $holiday;
        }

        return $holidays;
    }
}
