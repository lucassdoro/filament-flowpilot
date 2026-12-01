<?php

namespace LucasDoro\FlowPilot\Tests;

use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use Filament\Actions\ActionsServiceProvider;
use Filament\FilamentServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\ParallelTesting;
use Livewire\LivewireServiceProvider;
use LucasDoro\FlowPilot\FlowPilotServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use RyanChandler\BladeCaptureDirective\BladeCaptureDirectiveServiceProvider;

class TestCase extends Orchestra
{
    protected string $publicPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->publicPath = sys_get_temp_dir().'/flowpilot-public-'.(ParallelTesting::token() ?: 'serial');
        File::deleteDirectory($this->publicPath);
        File::ensureDirectoryExists($this->publicPath);
        $this->app->usePublicPath($this->publicPath);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->publicPath);

        parent::tearDown();
    }

    protected function getPackageProviders($app): array
    {
        return [
            ActionsServiceProvider::class,
            BladeCaptureDirectiveServiceProvider::class,
            BladeHeroiconsServiceProvider::class,
            BladeIconsServiceProvider::class,
            FilamentServiceProvider::class,
            FormsServiceProvider::class,
            InfolistsServiceProvider::class,
            LivewireServiceProvider::class,
            NotificationsServiceProvider::class,
            SchemasServiceProvider::class,
            SupportServiceProvider::class,
            FlowPilotServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));

        $compiledViews = sys_get_temp_dir().'/flowpilot-views-'.(ParallelTesting::token() ?: 'serial');
        File::ensureDirectoryExists($compiledViews);
        $app['config']->set('view.compiled', $compiledViews);
    }

    protected function installEditor(): void
    {
        File::ensureDirectoryExists(public_path('vendor/flowpilot/drawio'));
        File::put(public_path('vendor/flowpilot/drawio/index.html'), '<html></html>');
    }
}
