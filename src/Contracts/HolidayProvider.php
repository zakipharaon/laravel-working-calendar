<?php

declare(strict_types=1);

namespace Zaki\WorkingCalendar\Contracts;

use Zaki\WorkingCalendar\Data\Holiday;

interface HolidayProvider
{
    /**
     * @return list<Holiday>
     */
    public function holidays(
        int $year,
        string $countryCode,
        ?string $subdivision = null,
    ): array;
}
