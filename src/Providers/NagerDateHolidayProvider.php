<?php

declare(strict_types=1);

namespace Zaki\WorkingCalendar\Providers;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Http\Client\Factory as HttpFactory;
use Throwable;
use Zaki\WorkingCalendar\Contracts\HolidayProvider;
use Zaki\WorkingCalendar\Data\Holiday;
use Zaki\WorkingCalendar\Exceptions\HolidayProviderException;
use Zaki\WorkingCalendar\Exceptions\UnsupportedCountryException;

final class NagerDateHolidayProvider implements HolidayProvider
{
    public function __construct(
        private readonly HttpFactory $http,
        private readonly CacheRepository $cache,
        private readonly ConfigRepository $config,
    ) {
    }

    public function holidays(
        int $year,
        string $countryCode,
        ?string $subdivision = null,
    ): array {
        $countryCode = strtoupper($countryCode);
        $subdivision = $subdivision !== null ? strtoupper($subdivision) : null;

        $cacheKey = sprintf(
            'working-calendar:nager:%s:%s:%d',
            $countryCode,
            $subdivision ?? 'global',
            $year
        );

        $ttl = (int) $this->config->get('working-calendar.cache_ttl_seconds', 2592000);

        return $this->cache->remember(
            $cacheKey,
            $ttl,
            fn (): array => $this->requestHolidays($year, $countryCode, $subdivision)
        );
    }

    /**
     * @return list<Holiday>
     */
    private function requestHolidays(
        int $year,
        string $countryCode,
        ?string $subdivision,
    ): array {
        $baseUrl = rtrim(
            (string) $this->config->get('working-calendar.nager.base_url', 'https://date.nager.at'),
            '/'
        );

        try {
            $response = $this->http
                ->acceptJson()
                ->connectTimeout((int) $this->config->get(
                    'working-calendar.nager.connect_timeout_seconds',
                    5
                ))
                ->timeout((int) $this->config->get(
                    'working-calendar.nager.timeout_seconds',
                    10
                ))
                ->get(sprintf(
                    '%s/api/v3/PublicHolidays/%d/%s',
                    $baseUrl,
                    $year,
                    $countryCode
                ));

            if ($response->status() === 404) {
                throw new UnsupportedCountryException(
                    "Nager.Date does not support country code [{$countryCode}] for year [{$year}]."
                );
            }

            $response->throw();

            $rows = $response->json();

            if (! is_array($rows)) {
                throw new HolidayProviderException(
                    'Nager.Date returned an invalid JSON response.'
                );
            }

            $holidays = [];

            foreach ($rows as $row) {
                if (! is_array($row) || ! isset($row['date'])) {
                    continue;
                }

                $global = (bool) ($row['global'] ?? true);
                $counties = array_values(array_map(
                    static fn (mixed $value): string => strtoupper((string) $value),
                    (array) ($row['counties'] ?? [])
                ));

                if (
                    $subdivision !== null
                    && ! $global
                    && ! in_array($subdivision, $counties, true)
                ) {
                    continue;
                }

                $holidays[] = Holiday::fromArray([
                    'date' => $row['date'],
                    'name' => $row['name'] ?? $row['localName'] ?? 'Holiday',
                    'local_name' => $row['localName'] ?? $row['name'] ?? 'Holiday',
                    'global' => $global,
                    'counties' => $counties,
                    'fixed' => $row['fixed'] ?? false,
                    'launch_year' => $row['launchYear'] ?? null,
                    'types' => $row['types'] ?? ['Public'],
                ], $countryCode, 'nager-date');
            }

            return $holidays;
        } catch (UnsupportedCountryException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw new HolidayProviderException(
                "Unable to load holidays from Nager.Date: {$exception->getMessage()}",
                previous: $exception
            );
        }
    }
}
