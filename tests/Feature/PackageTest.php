<?php

use Filament\Support\Facades\FilamentAsset;

it('ships the editor config', function () {
    expect(config('flowpilot.version'))->toBe('32.7.10')
        ->and(config('flowpilot.checksum'))->toHaveLength(64)
        ->and(config('flowpilot.path'))->toBe('vendor/flowpilot/drawio')
        ->and(config('flowpilot.url'))->toBeNull()
        ->and(config('flowpilot.stealth'))->toBeTrue();
});

it('registers the alpine component and stylesheet', function () {
    expect(FilamentAsset::getAlpineComponentSrc('diagram-editor', 'lucassdoro/filament-flowpilot'))
        ->toContain('js/lucassdoro/filament-flowpilot/components/diagram-editor.js')
        ->and(FilamentAsset::getStyleHref('flowpilot', 'lucassdoro/filament-flowpilot'))
        ->toContain('css/lucassdoro/filament-flowpilot/flowpilot.css');
});

it('ships matching translations', function () {
    $english = require __DIR__.'/../../resources/lang/en/flowpilot.php';
    $portuguese = require __DIR__.'/../../resources/lang/pt_BR/flowpilot.php';

    expect(array_keys($portuguese))->toEqualCanonicalizing(array_keys($english));
});
