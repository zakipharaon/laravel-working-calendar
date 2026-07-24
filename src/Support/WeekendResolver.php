<?php

declare(strict_types=1);

namespace Zaki\WorkingCalendar\Support;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use InvalidArgumentException;

final class WeekendResolver
{
    /**
     * CLDR 48 territory exceptions. Territories not listed use Saturday-Sunday.
     *
     * @var array<string, array{0:int, 1:int}>
     */
    private const WEEKEND_RANGES = [
        'AF' => [4, 5],
        'BH' => [5, 6],
        'DZ' => [5, 6],
        'EG' => [5, 6],
        'IL' => [5, 6],
        'IN' => [7, 7],
        'IQ' => [5, 6],
        'IR' => [5, 5],
        'JO' => [5, 6],
        'KW' => [5, 6],
        'LY' => [5, 6],
        'OM' => [5, 6],
        'QA' => [5, 6],
        'SA' => [5, 6],
        'SD' => [5, 6],
        'SY' => [5, 6],
        'UG' => [7, 7],
        'YE' => [5, 6],
    ];

    public function __construct(
        private readonly ConfigRepository $config,
    ) {
    }

    /**
     * @return list<int>
     */
    public function daysFor(string $countryCode): array
    {
        $countryCode = strtoupper($countryCode);
        $override = $this->config->get("working-calendar.weekends.{$countryCode}");

        if (is_array($override) && $override !== []) {
            $days = array_values(array_unique(array_map('intval', $override)));

            foreach ($days as $day) {
                if ($day < 1 || $day > 7) {
                    throw new InvalidArgumentException(
                        "Weekend day [{$day}] must use ISO-8601 values 1 through 7."
                    );
                }
            }

            sort($days);

            return $days;
        }

        [$start, $end] = self::WEEKEND_RANGES[$countryCode] ?? [6, 7];

        return $this->expandRange($start, $end);
    }

    public function isWeekend(CarbonImmutable $date, string $countryCode): bool
    {
        return in_array($date->dayOfWeekIso, $this->daysFor($countryCode), true);
    }

    /**
     * @return list<int>
     */
    private function expandRange(int $start, int $end): array
    {
        $days = [];
        $current = $start;

        for ($i = 0; $i < 7; $i++) {
            $days[] = $current;

            if ($current === $end) {
                return $days;
            }

            $current = $current === 7 ? 1 : $current + 1;
        }

        throw new InvalidArgumentException('Invalid weekend range.');
    }
}
