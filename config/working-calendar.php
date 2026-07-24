<?php

declare(strict_types=1);

use Zaki\WorkingCalendar\Providers\NagerDateHolidayProvider;
use Zaki\WorkingCalendar\Providers\YasumiHolidayProvider;

return [
    /*
    |--------------------------------------------------------------------------
    | Defaults
    |--------------------------------------------------------------------------
    */
    'default_country' => env('WORKING_CALENDAR_COUNTRY', 'TR'),
    'default_timezone' => env('WORKING_CALENDAR_TIMEZONE', env('APP_TIMEZONE', 'UTC')),

    /*
    |--------------------------------------------------------------------------
    | Holiday providers
    |--------------------------------------------------------------------------
    |
    | Providers are tried in order. The Nager.Date provider gives broad online
    | coverage. Yasumi is an optional offline fallback and must be installed
    | separately with: composer require azuyalabs/yasumi
    */
    'providers' => [
        NagerDateHolidayProvider::class,
        YasumiHolidayProvider::class,
    ],

    'cache_ttl_seconds' => (int) env('WORKING_CALENDAR_CACHE_TTL', 60 * 60 * 24 * 30),
    'max_search_days' => (int) env('WORKING_CALENDAR_MAX_SEARCH_DAYS', 370),

    'nager' => [
        'base_url' => env('NAGER_DATE_BASE_URL', 'https://date.nager.at'),
        'timeout_seconds' => (int) env('NAGER_DATE_TIMEOUT', 10),
        'connect_timeout_seconds' => (int) env('NAGER_DATE_CONNECT_TIMEOUT', 5),
    ],

    /*
    |--------------------------------------------------------------------------
    | Weekend overrides
    |--------------------------------------------------------------------------
    |
    | ISO-8601 weekday numbers: Monday=1 ... Sunday=7.
    | Most country rules come from the bundled CLDR-based resolver. Put company
    | or country-specific exceptions here.
    */
    'weekends' => [
        // 'TR' => [6, 7],
        // 'SA' => [5, 6],
        // 'IN' => [7],
    ],

    /*
    |--------------------------------------------------------------------------
    | Date overrides
    |--------------------------------------------------------------------------
    |
    | Forced working days have the highest priority. They can reopen a weekend
    | or public holiday. Forced non-working days are applied next.
    */
    'forced_working_days' => [
        // 'TR' => ['2026-10-31'],
    ],

    'forced_non_working_days' => [
        // 'TR' => ['2026-12-31'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Custom holidays
    |--------------------------------------------------------------------------
    |
    | Use this for company closures, newly announced one-off holidays, or a
    | correction that has not reached the upstream provider yet.
    */
    'custom_holidays' => [
        // 'TR' => [
        //     [
        //         'date' => '2026-12-31',
        //         'name' => 'Company Closure',
        //         'local_name' => 'Şirket Tatili',
        //         'global' => true,
        //         'types' => ['Company'],
        //     ],
        // ],
    ],
];
