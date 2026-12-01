<?php

use Illuminate\Http\Client\ConnectionException;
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

function fakeDownload(string $bytes): void
{
    Http::fake(['github.com/*' => Http::response($bytes)]);
}

function fakeRelease(string $bytes, string $version = '32.7.10'): void
{
    config(['flowpilot.version' => $version, 'flowpilot.checksum' => hash('sha256', $bytes)]);

    fakeDownload($bytes);
}

function installedEditor(string $index = 'old', string $version = '32.7.10'): string
{
    $target = public_path('vendor/flowpilot/drawio');
    File::ensureDirectoryExists($target);
    File::put($target.'/index.html', $index);
    File::put($target.'/.flowpilot-version', $version);

    return $target;
}

function leftovers(): array
{
    return array_values(array_filter(
        File::directories(public_path('vendor/flowpilot')),
        fn (string $directory) => basename($directory) !== 'drawio',
    ));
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
        ->and(File::get($target.'/.flowpilot-version'))->toBe('32.7.10')
        ->and(leftovers())->toBe([]);

    Http::assertSent(fn ($request) => $request->url() === 'https://github.com/jgraph/drawio/releases/download/v32.7.10/draw.war');
});

it('verifies the release this version of the package ships with by default', function () {
    fakeDownload(drawioArchive(['index.html' => 'tampered']));

    $this->artisan('flowpilot:install')
        ->expectsOutputToContain('does not match the configured checksum')
        ->assertFailed();
});

it('refuses an archive that does not match the checksum', function () {
    fakeDownload(drawioArchive(['index.html' => 'tampered']));
    config(['flowpilot.version' => '32.7.10', 'flowpilot.checksum' => str_repeat('a', 64)]);

    $this->artisan('flowpilot:install')->assertFailed();

    expect(File::exists(public_path('vendor/flowpilot/drawio')))->toBeFalse();
});

it('fails when the download fails', function () {
    Http::fake(['github.com/*' => Http::response('Not Found', 404)]);

    $this->artisan('flowpilot:install')
        ->expectsOutputToContain('HTTP 404')
        ->assertFailed();
});

it('fails without a stack trace when the connection fails', function () {
    Http::fake(['github.com/*' => fn () => throw new ConnectionException('Connection timed out')]);

    $this->artisan('flowpilot:install')
        ->expectsOutputToContain('Connection timed out')
        ->assertFailed();
});

it('fails when the download is not an archive', function () {
    fakeRelease('not a zip');

    $this->artisan('flowpilot:install')
        ->expectsOutputToContain('not a valid archive')
        ->assertFailed();
});

it('fails when the archive has no editor', function () {
    fakeRelease(drawioArchive(['WEB-INF/web.xml' => '<web-app/>']));

    $this->artisan('flowpilot:install')->assertFailed();

    expect(File::exists(public_path('vendor/flowpilot/drawio')))->toBeFalse();
});

it('skips entries that would escape the editor folder', function () {
    fakeRelease(drawioArchive(['index.html' => 'editor', '../escaped.js' => 'x', 'js/a..b.js' => 'kept']));

    $this->artisan('flowpilot:install')->assertSuccessful();

    expect(File::exists(public_path('vendor/flowpilot/escaped.js')))->toBeFalse()
        ->and(File::exists(public_path('vendor/flowpilot/drawio/js/a..b.js')))->toBeTrue();
});

it('skips the download when the same version is installed', function () {
    installedEditor();
    Http::fake();

    $this->artisan('flowpilot:install')->assertSuccessful();

    Http::assertNothingSent();
});

it('reinstalls when the marker is there but the editor is missing', function () {
    $target = installedEditor();
    File::delete($target.'/index.html');
    fakeRelease(drawioArchive(['index.html' => 'new']));

    $this->artisan('flowpilot:install')->assertSuccessful();

    expect(File::get($target.'/index.html'))->toBe('new');
});

it('replaces an older install and reinstalls with --force', function () {
    $target = installedEditor();
    File::put($target.'/stale.js', 'old');
    fakeRelease(drawioArchive(['index.html' => 'new']));

    $this->artisan('flowpilot:install', ['--force' => true])->assertSuccessful();

    expect(File::exists($target.'/stale.js'))->toBeFalse()
        ->and(File::get($target.'/index.html'))->toBe('new')
        ->and(leftovers())->toBe([]);
});

it('keeps the current install when a reinstall fails', function () {
    $target = installedEditor();
    fakeRelease('not a zip');

    $this->artisan('flowpilot:install', ['--force' => true])->assertFailed();

    expect(File::get($target.'/index.html'))->toBe('old')
        ->and(File::get($target.'/.flowpilot-version'))->toBe('32.7.10')
        ->and(leftovers())->toBe([]);
});

it('refuses to replace a folder it did not install', function () {
    File::ensureDirectoryExists(public_path('vendor/flowpilot/drawio'));
    File::put(public_path('vendor/flowpilot/drawio/app.js'), 'someone else');
    fakeRelease(drawioArchive(['index.html' => 'editor']));

    $this->artisan('flowpilot:install', ['--force' => true])
        ->expectsOutputToContain('was not installed by FlowPilot')
        ->assertFailed();

    expect(File::get(public_path('vendor/flowpilot/drawio/app.js')))->toBe('someone else');
});

it('refuses an empty path', function (string $path) {
    config(['flowpilot.path' => $path]);
    File::put(public_path('index.php'), '<?php');
    Http::fake();

    $this->artisan('flowpilot:install')->assertFailed();

    expect(File::exists(public_path('index.php')))->toBeTrue();
    Http::assertNothingSent();
})->with(['empty' => [''], 'slash' => ['/']]);

it('installs into a custom path and version', function () {
    config(['flowpilot.path' => 'diagrams/editor']);
    fakeRelease(drawioArchive(['index.html' => 'editor']), '30.0.0');

    $this->artisan('flowpilot:install')->assertSuccessful();

    expect(File::get(public_path('diagrams/editor/.flowpilot-version')))->toBe('30.0.0');
    Http::assertSent(fn ($request) => str_contains($request->url(), '/v30.0.0/draw.war'));
});

it('requires a checksum for a pinned version', function () {
    fakeDownload(drawioArchive(['index.html' => 'editor']));
    config(['flowpilot.version' => '30.0.0', 'flowpilot.checksum' => null]);

    $this->artisan('flowpilot:install')
        ->expectsOutputToContain('--no-verify')
        ->assertFailed();

    expect(File::exists(public_path('vendor/flowpilot/drawio')))->toBeFalse();
});

it('installs without a checksum when asked to', function () {
    fakeDownload(drawioArchive(['index.html' => 'editor']));
    config(['flowpilot.version' => '30.0.0', 'flowpilot.checksum' => null]);

    $this->artisan('flowpilot:install', ['--no-verify' => true])
        ->expectsOutputToContain('No checksum configured')
        ->assertSuccessful();
});

it('accepts an uppercase checksum', function () {
    $bytes = drawioArchive(['index.html' => 'editor']);
    fakeRelease($bytes);
    config(['flowpilot.checksum' => strtoupper(hash('sha256', $bytes))]);

    $this->artisan('flowpilot:install')->assertSuccessful();
});
