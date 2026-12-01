# Contributing

Thanks for helping improve FlowPilot. Bug reports, fixes and documentation improvements are welcome.

## Reporting a bug

Open an issue with the PHP, Laravel, Filament and FlowPilot versions, the browser, the field configuration and, when it helps, the diagram that shows the problem.

Security issues follow [SECURITY.md](SECURITY.md) instead.

## Development

```bash
composer install
```

Run the checks before opening a pull request:

```bash
composer test
composer analyse
composer format
```

To test against Filament 4, require it before running the suite:

```bash
composer require "filament/filament:^4.13" --no-update
composer update
```

The browser side lives in `resources/dist/diagram-editor.js` and `resources/dist/flowpilot.css`. They are plain files with no build step, so keep them that way.
