<?php

declare(strict_types=1);

namespace Zaki\WorkingCalendar;

use Illuminate\Support\ServiceProvider;
use Zaki\WorkingCalendar\Console\CheckWorkingDayCommand;
use Zaki\WorkingCalendar\Contracts\HolidayProvider;
use Zaki\WorkingCalendar\Providers\FallbackHolidayProvider;
use Zaki\WorkingCalendar\Support\WeekendResolver;

final class WorkingCalendarServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/working-calendar.php',
            'working-calendar'
        );

        $this->app->singleton(WeekendResolver::class);

        $this->app->singleton(
            HolidayProvider::class,
            FallbackHolidayProvider::class
        );

        $this->app->singleton(WorkingCalendar::class);
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/working-calendar.php' =>
                config_path('working-calendar.php'),
        ], 'working-calendar-config');

        if ($this->app->runningInConsole()) {
            $this->commands([
                CheckWorkingDayCommand::class,
            ]);
        }
    }
}
