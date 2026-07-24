<?php

declare(strict_types=1);

namespace Zaki\WorkingCalendar\Tests;

use Illuminate\Config\Repository;
use PHPUnit\Framework\TestCase;
use Zaki\WorkingCalendar\Support\WeekendResolver;
use Zaki\WorkingCalendar\Tests\Fakes\ArrayHolidayProvider;
use Zaki\WorkingCalendar\WorkingCalendar;

final class WorkingCalendarTest extends TestCase
{
    public function test_it_detects_a_holiday_and_adjacent_working_days(): void
    {
        $calendar = $this->calendar([
            'TR' => [
                [
                    'date' => '2026-04-23',
                    'name' => 'National Holiday',
                    'local_name' => 'Ulusal Bayram',
                ],
            ],
        ]);

        $status = $calendar->inspect('2026-04-23', 'TR');

        self::assertTrue($status->isHoliday);
        self::assertFalse($status->isWorkingDay);
        self::assertSame('2026-04-22', $status->previousWorkingDay->toDateString());
        self::assertSame('2026-04-24', $status->nextWorkingDay->toDateString());
    }

    public function test_it_skips_a_weekend(): void
    {
        $calendar = $this->calendar();

        self::assertSame(
            '2026-04-27',
            $calendar->nextWorkingDay('2026-04-25', 'TR')->toDateString()
        );
    }

    public function test_it_uses_country_specific_weekends(): void
    {
        $calendar = $this->calendar();

        self::assertTrue($calendar->isWeekend('2026-07-24', 'SA'));
        self::assertTrue($calendar->isWeekend('2026-07-25', 'SA'));
        self::assertFalse($calendar->isWeekend('2026-07-26', 'SA'));
    }

    public function test_forced_working_day_has_highest_priority(): void
    {
        $calendar = $this->calendar(
            holidays: [],
            configOverrides: [
                'forced_working_days' => [
                    'TR' => ['2026-04-25'],
                ],
            ]
        );

        self::assertTrue($calendar->isWorkingDay('2026-04-25', 'TR'));
    }

    /**
     * @param array<string, list<array<string, mixed>>> $holidays
     * @param array<string, mixed> $configOverrides
     */
    private function calendar(
        array $holidays = [],
        array $configOverrides = [],
    ): WorkingCalendar {
        $defaults = [
            'default_country' => 'TR',
            'default_timezone' => 'Europe/Istanbul',
            'max_search_days' => 370,
            'weekends' => [],
            'forced_working_days' => [],
            'forced_non_working_days' => [],
            'custom_holidays' => [],
        ];

        $config = new Repository([
            'working-calendar' => array_replace_recursive(
                $defaults,
                $configOverrides
            ),
        ]);

        return new WorkingCalendar(
            holidayProvider: new ArrayHolidayProvider($holidays),
            weekendResolver: new WeekendResolver($config),
            config: $config,
        );
    }
}
