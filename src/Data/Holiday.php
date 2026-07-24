<?php

declare(strict_types=1);

namespace Zaki\WorkingCalendar\Data;

use Carbon\CarbonImmutable;
use JsonSerializable;

final readonly class Holiday implements JsonSerializable
{
    /**
     * @param list<string> $subdivisions
     * @param list<string> $types
     */
    public function __construct(
        public CarbonImmutable $date,
        public string $countryCode,
        public string $name,
        public string $localName,
        public bool $global = true,
        public array $subdivisions = [],
        public bool $fixed = false,
        public ?int $launchYear = null,
        public array $types = ['Public'],
        public string $source = 'unknown',
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data, string $countryCode, string $source = 'custom'): self
    {
        $date = CarbonImmutable::parse((string) $data['date'], 'UTC')->startOfDay();

        return new self(
            date: $date,
            countryCode: strtoupper($countryCode),
            name: (string) ($data['name'] ?? $data['local_name'] ?? 'Holiday'),
            localName: (string) ($data['local_name'] ?? $data['name'] ?? 'Holiday'),
            global: (bool) ($data['global'] ?? true),
            subdivisions: array_values(array_map(
                static fn (mixed $value): string => strtoupper((string) $value),
                (array) ($data['subdivisions'] ?? $data['counties'] ?? [])
            )),
            fixed: (bool) ($data['fixed'] ?? false),
            launchYear: isset($data['launch_year']) ? (int) $data['launch_year'] : null,
            types: array_values(array_map(
                static fn (mixed $value): string => (string) $value,
                (array) ($data['types'] ?? ['Public'])
            )),
            source: $source,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'date' => $this->date->toDateString(),
            'country_code' => $this->countryCode,
            'name' => $this->name,
            'local_name' => $this->localName,
            'global' => $this->global,
            'subdivisions' => $this->subdivisions,
            'fixed' => $this->fixed,
            'launch_year' => $this->launchYear,
            'types' => $this->types,
            'source' => $this->source,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
