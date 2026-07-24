<?php

declare(strict_types=1);

namespace Zaki\WorkingCalendar\Data;

use Carbon\CarbonImmutable;
use JsonSerializable;

final readonly class WorkingDayStatus implements JsonSerializable
{
    /**
     * @param list<Holiday> $holidays
     */
    public function __construct(
        public CarbonImmutable $date,
        public string $countryCode,
        public ?string $subdivision,
        public bool $isWorkingDay,
        public bool $isWeekend,
        public bool $isHoliday,
        public bool $isForcedWorkingDay,
        public bool $isForcedNonWorkingDay,
        public array $holidays,
        public CarbonImmutable $previousWorkingDay,
        public CarbonImmutable $nextWorkingDay,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'date' => $this->date->toDateString(),
            'country_code' => $this->countryCode,
            'subdivision' => $this->subdivision,
            'is_working_day' => $this->isWorkingDay,
            'is_weekend' => $this->isWeekend,
            'is_holiday' => $this->isHoliday,
            'is_forced_working_day' => $this->isForcedWorkingDay,
            'is_forced_non_working_day' => $this->isForcedNonWorkingDay,
            'holidays' => array_map(
                static fn (Holiday $holiday): array => $holiday->toArray(),
                $this->holidays
            ),
            'previous_working_day' => $this->previousWorkingDay->toDateString(),
            'next_working_day' => $this->nextWorkingDay->toDateString(),
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
