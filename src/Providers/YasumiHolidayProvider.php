<?php

declare(strict_types=1);

namespace Zaki\WorkingCalendar\Providers;

use Throwable;
use Zaki\WorkingCalendar\Contracts\HolidayProvider;
use Zaki\WorkingCalendar\Data\Holiday;
use Zaki\WorkingCalendar\Exceptions\HolidayProviderException;

final class YasumiHolidayProvider implements HolidayProvider
{
    public function holidays(
        int $year,
        string $countryCode,
        ?string $subdivision = null,
    ): array {
        if (! class_exists(\Yasumi\Yasumi::class)) {
            throw new HolidayProviderException(
                'Yasumi is not installed. Run: composer require azuyalabs/yasumi'
            );
        }

        $countryCode = strtoupper($countryCode);
        $providerCode = strtoupper($subdivision ?? $countryCode);

        try {
            $provider = \Yasumi\Yasumi::createByISO3166_2($providerCode, $year);
            $holidays = [];

            foreach ($provider as $holiday) {
                $type = method_exists($holiday, 'getType')
                    ? $holiday->getType()
                    : 'Official';

                if (is_object($type) && isset($type->value)) {
                    $type = $type->value;
                }

                $name = method_exists($holiday, 'getName')
                    ? (string) $holiday->getName()
                    : 'Holiday';

                $holidays[] = Holiday::fromArray([
                    'date' => $holiday->format('Y-m-d'),
                    'name' => $name,
                    'local_name' => $name,
                    'global' => $subdivision === null,
                    'counties' => $subdivision !== null ? [$subdivision] : [],
                    'types' => [(string) $type],
                ], $countryCode, 'yasumi');
            }

            return $holidays;
        } catch (Throwable $exception) {
            throw new HolidayProviderException(
                "Unable to load holidays from Yasumi: {$exception->getMessage()}",
                previous: $exception
            );
        }
    }
}
