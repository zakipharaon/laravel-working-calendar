<?php

declare(strict_types=1);

namespace Zaki\WorkingCalendar\Console;

use Illuminate\Console\Command;
use JsonException;
use Zaki\WorkingCalendar\WorkingCalendar;

final class CheckWorkingDayCommand extends Command
{
    protected $signature = 'working-calendar:check
        {country? : ISO 3166-1 alpha-2 country code}
        {--date= : Date in YYYY-MM-DD format; defaults to today}
        {--subdivision= : Optional ISO 3166-2 subdivision code}
        {--timezone= : Optional IANA timezone}';

    protected $description = 'Check whether a date is a working day and show adjacent working days.';

    public function handle(WorkingCalendar $calendar): int
    {
        $status = $calendar->inspect(
            date: $this->option('date') ?: null,
            countryCode: $this->argument('country') ?: null,
            subdivision: $this->option('subdivision') ?: null,
            timezone: $this->option('timezone') ?: null,
        );

        try {
            $this->line(json_encode(
                $status->toArray(),
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            ));
        } catch (JsonException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
