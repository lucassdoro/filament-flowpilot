<?php

namespace LucasDoro\FlowPilot;

use Filament\Support\Assets\AlpineComponent;
use Filament\Support\Assets\Css;
use Filament\Support\Facades\FilamentAsset;
use LucasDoro\FlowPilot\Commands\InstallEditorCommand;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class FlowPilotServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('flowpilot')
            ->hasConfigFile()
            ->hasViews()
            ->hasTranslations()
            ->hasCommand(InstallEditorCommand::class);
    }

    public function packageBooted(): void
    {
        FilamentAsset::register([
            AlpineComponent::make('diagram-editor', __DIR__.'/../resources/dist/diagram-editor.js'),
            Css::make('flowpilot', __DIR__.'/../resources/dist/flowpilot.css'),
        ], 'lucassdoro/filament-flowpilot');
    }
}
