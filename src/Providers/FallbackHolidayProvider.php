<?php

declare(strict_types=1);

namespace Zaki\WorkingCalendar\Providers;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Container\Container;
use Throwable;
use Zaki\WorkingCalendar\Contracts\HolidayProvider;
use Zaki\WorkingCalendar\Exceptions\HolidayProviderException;

final class FallbackHolidayProvider implements HolidayProvider
{
    public function __construct(
        private readonly Container $container,
        private readonly ConfigRepository $config,
    ) {
    }

    public function holidays(
        int $year,
        string $countryCode,
        ?string $subdivision = null,
    ): array {
        $providers = (array) $this->config->get('working-calendar.providers', []);
        $errors = [];

        foreach ($providers as $providerClass) {
            if (! is_string($providerClass) || $providerClass === self::class) {
                continue;
            }

            try {
                $provider = $this->container->make($providerClass);

                if (! $provider instanceof HolidayProvider) {
                    $errors[] = "{$providerClass} does not implement HolidayProvider.";
                    continue;
                }

                return $provider->holidays($year, $countryCode, $subdivision);
            } catch (Throwable $exception) {
                $errors[] = "{$providerClass}: {$exception->getMessage()}";
            }
        }

        throw new HolidayProviderException(
            'Every configured holiday provider failed. '.implode(' | ', $errors)
        );
    }
}
