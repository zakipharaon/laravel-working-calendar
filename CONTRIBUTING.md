# Contributing

Contributions are welcome.

## Development setup

```bash
composer install
composer check
```

## Pull requests

1. Create a focused branch from `main`.
2. Add or update tests for behavioral changes.
3. Run `composer check`.
4. Explain the reason for the change and any compatibility impact.

Do not silently convert holiday-provider failures into an empty holiday list.
Incorrectly treating a holiday as a working day can affect settlement, payroll,
and operational deadlines.
