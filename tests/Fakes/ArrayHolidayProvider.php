<?php

declare(strict_types=1);

namespace Zaki\WorkingCalendar\Tests\Fakes;

use Zaki\WorkingCalendar\Contracts\HolidayProvider;
use Zaki\WorkingCalendar\Data\Holiday;

final class ArrayHolidayProvider implements HolidayProvider
{
    /**
     * @param array<string, list<array<string, mixed>>> $holidays
     */
    public function __construct(
        private readonly array $holidays = [],
    ) {
    }

    public function holidays(
        int $year,
        string $countryCode,
        ?string $subdivision = null,
    ): array {
        $rows = $this->holidays[strtoupper($countryCode)] ?? [];

        return array_values(array_map(
            static fn (array $row): Holiday => Holiday::fromArray(
                $row,
                $countryCode,
                'test'
            ),
            array_filter(
                $rows,
                static fn (array $row): bool =>
                    str_starts_with((string) $row['date'], (string) $year)
            )
        ));
    }
}
