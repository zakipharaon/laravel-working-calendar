# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.0.1] - 2026-07-25

### Fixed

- Holiday sorting now uses Carbon date comparison via the spaceship operator.

## [1.0.0] - 2026-07-24

### Added

- Public and national holiday detection by ISO 3166-1 country code.
- Country-specific weekend detection with configurable overrides.
- Previous and next working-day calculations.
- Addition and subtraction of working days.
- Optional subdivision support through ISO 3166-2 codes.
- Nager.Date provider with caching.
- Optional Yasumi offline fallback.
- Custom holiday and forced working/non-working date overrides.
- Laravel facade, service provider, configuration publishing, and Artisan command.

[Unreleased]: https://github.com/zakipharaon/laravel-working-calendar/compare/v1.0.1...HEAD
[1.0.1]: https://github.com/zakipharaon/laravel-working-calendar/compare/v1.0.0...v1.0.1
[1.0.0]: https://github.com/zakipharaon/laravel-working-calendar/releases/tag/v1.0.0
