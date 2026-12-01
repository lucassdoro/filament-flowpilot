<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

function drawioArchive(array $files): string
{
    $path = tempnam(sys_get_temp_dir(), 'flowpilot-war');
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::OVERWRITE);

    foreach ($files as $name => $contents) {
        $zip->addFromString($name, $contents);
    }

    $zip->close();
    $bytes = file_get_contents($path);
    unlink($path);

    return $bytes;
}

function fakeRelease(string $bytes): void
{
    config(['flowpilot.checksum' => hash('sha256', $bytes)]);

    Http::fake(['github.com/*' => Http::response($bytes)]);
}

it('downloads, verifies and extracts the editor without the servlet files', function () {
    fakeRelease(drawioArchive([
        'index.html' => '<html>draw.io</html>',
        'js/app.min.js' => 'app',
        'WEB-INF/web.xml' => '<web-app/>',
        'META-INF/MANIFEST.MF' => 'Manifest',
    ]));

    $this->artisan('flowpilot:install')->assertSuccessful();

    $target = public_path('vendor/flowpilot/drawio');

    expect(File::get($target.'/index.html'))->toBe('<html>draw.io</html>')
        ->and(File::exists($target.'/js/app.min.js'))->toBeTrue()
        ->and(File::exists($target.'/WEB-INF'))->toBeFalse()
        ->and(File::exists($target.'/META-INF'))->toBeFalse()
        ->and(File::get($target.'/.flowpilot-version'))->toBe('32.7.10');

    Http::assertSent(fn ($request) => $request->url() === 'https://github.com/jgraph/drawio/releases/download/v32.7.10/draw.war');
});

it('refuses an archive that does not match the checksum', function () {
    Http::fake(['github.com/*' => Http::response(drawioArchive(['index.html' => 'tampered']))]);
    config(['flowpilot.checksum' => str_repeat('a', 64)]);

    $this->artisan('flowpilot:install')->assertFailed();

    expect(File::exists(public_path('vendor/flowpilot/drawio')))->toBeFalse();
});

it('fails when the download fails', function () {
    Http::fake(['github.com/*' => Http::response('Not Found', 404)]);

    $this->artisan('flowpilot:install')->assertFailed();
});

it('fails when the archive has no editor', function () {
    fakeRelease(drawioArchive(['WEB-INF/web.xml' => '<web-app/>']));

    $this->artisan('flowpilot:install')->assertFailed();

    expect(File::exists(public_path('vendor/flowpilot/drawio')))->toBeFalse();
});

it('skips the download when the same version is installed', function () {
    File::ensureDirectoryExists(public_path('vendor/flowpilot/drawio'));
    File::put(public_path('vendor/flowpilot/drawio/.flowpilot-version'), '32.7.10');
    Http::fake();

    $this->artisan('flowpilot:install')->assertSuccessful();

    Http::assertNothingSent();
});

it('replaces an older install and reinstalls with --force', function () {
    $target = public_path('vendor/flowpilot/drawio');
    File::ensureDirectoryExists($target);
    File::put($target.'/stale.js', 'old');
    File::put($target.'/.flowpilot-version', '32.7.10');

    fakeRelease(drawioArchive(['index.html' => 'new']));

    $this->artisan('flowpilot:install', ['--force' => true])->assertSuccessful();

    expect(File::exists($target.'/stale.js'))->toBeFalse()
        ->and(File::get($target.'/index.html'))->toBe('new');
});

it('installs into a custom path and version', function () {
    config(['flowpilot.path' => 'diagrams/editor', 'flowpilot.version' => '30.0.0']);
    fakeRelease(drawioArchive(['index.html' => 'editor']));

    $this->artisan('flowpilot:install')->assertSuccessful();

    expect(File::get(public_path('diagrams/editor/.flowpilot-version')))->toBe('30.0.0');
    Http::assertSent(fn ($request) => str_contains($request->url(), '/v30.0.0/draw.war'));
});

it('warns and installs when no checksum is configured', function () {
    Http::fake(['github.com/*' => Http::response(drawioArchive(['index.html' => 'editor']))]);
    config(['flowpilot.checksum' => null]);

    $this->artisan('flowpilot:install')
        ->expectsOutputToContain('No checksum configured')
        ->assertSuccessful();
});
