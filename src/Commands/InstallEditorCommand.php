<?php

namespace LucasDoro\FlowPilot\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use LucasDoro\FlowPilot\Editor;
use RuntimeException;
use Throwable;
use ZipArchive;

class InstallEditorCommand extends Command
{
    protected const MARKER = '.flowpilot-version';

    protected $signature = 'flowpilot:install
        {--force : Reinstall even when this version is already installed}
        {--no-verify : Install even when no checksum is configured}';

    protected $description = 'Download the draw.io editor into the public directory';

    public function handle(): int
    {
        $version = Editor::version();
        $archive = tempnam(sys_get_temp_dir(), 'flowpilot');
        $staging = null;

        try {
            $target = $this->target();

            if (! $this->option('force') && $this->isInstalled($target, $version)) {
                $this->components->info("draw.io {$version} is already installed.");

                return self::SUCCESS;
            }

            $this->components->task("Downloading draw.io {$version}", fn () => $this->download($version, $archive));
            $this->verify($archive);

            $staging = dirname($target).'/.flowpilot-'.Str::random(8);
            $this->components->task('Extracting the editor', fn () => $this->extract($archive, $staging));
            File::put($staging.'/'.static::MARKER, $version);

            $this->replace($target, $staging);
        } catch (Throwable $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        } finally {
            File::delete($archive);

            if ($staging) {
                File::deleteDirectory($staging);
            }
        }

        $this->components->info("draw.io {$version} installed in public/".Editor::path().'.');

        return self::SUCCESS;
    }

    protected function target(): string
    {
        if (Editor::path() === '') {
            throw new RuntimeException('Set flowpilot.path to a folder inside the public directory.');
        }

        $target = public_path(Editor::path());

        if (File::isDirectory($target) && ! is_file($target.'/'.static::MARKER) && ! File::isEmptyDirectory($target)) {
            throw new RuntimeException('public/'.Editor::path().' already exists and was not installed by FlowPilot.');
        }

        return $target;
    }

    protected function isInstalled(string $target, string $version): bool
    {
        if (! is_file($target.'/index.html') || ! is_file($target.'/'.static::MARKER)) {
            return false;
        }

        return trim(File::get($target.'/'.static::MARKER)) === $version;
    }

    protected function download(string $version, string $archive): void
    {
        $url = str_replace('{version}', $version, (string) config('flowpilot.download_url'));

        try {
            $response = Http::connectTimeout(15)->timeout(600)->sink($archive)->get($url);
        } catch (ConnectionException $exception) {
            throw new RuntimeException("Could not download {$url}: {$exception->getMessage()}");
        }

        if ($response->failed()) {
            throw new RuntimeException("Could not download {$url} (HTTP {$response->status()}).");
        }
    }

    protected function verify(string $archive): void
    {
        $checksum = Editor::checksum();

        if (blank($checksum) && $this->option('no-verify')) {
            $this->components->warn('No checksum configured, skipping verification.');

            return;
        }

        if (blank($checksum)) {
            throw new RuntimeException('No checksum configured. Set flowpilot.checksum, or pass --no-verify to install without one.');
        }

        $hash = hash_file('sha256', $archive);

        if ($hash === false || ! hash_equals(strtolower($checksum), $hash)) {
            throw new RuntimeException('The downloaded file does not match the configured checksum.');
        }
    }

    protected function extract(string $archive, string $staging): void
    {
        $zip = new ZipArchive;

        if ($zip->open($archive) !== true) {
            throw new RuntimeException('The downloaded file is not a valid archive.');
        }

        $entries = [];

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $name = $zip->getNameIndex($index);

            if ($this->isPublicEntry($name)) {
                $entries[] = $name;
            }
        }

        File::ensureDirectoryExists($staging);
        $extracted = $entries !== [] && $zip->extractTo($staging, $entries);
        $zip->close();

        if (! $extracted || ! is_file($staging.'/index.html')) {
            throw new RuntimeException('The archive does not contain the draw.io editor.');
        }
    }

    protected function replace(string $target, string $staging): void
    {
        $backup = File::isDirectory($target) ? $target.'.old-'.Str::random(8) : null;

        if ($backup && ! File::moveDirectory($target, $backup)) {
            throw new RuntimeException('Could not move the current editor out of public/'.Editor::path().'.');
        }

        if (! File::moveDirectory($staging, $target)) {
            if ($backup && ! File::moveDirectory($backup, $target)) {
                throw new RuntimeException("Could not move the new editor into place. The previous editor is in {$backup}.");
            }

            throw new RuntimeException('Could not move the new editor into public/'.Editor::path().'.');
        }

        if ($backup && ! File::deleteDirectory($backup)) {
            $this->components->warn("Could not remove the previous editor from {$backup}.");
        }
    }

    protected function isPublicEntry(string $name): bool
    {
        $segments = explode('/', str_replace('\\', '/', $name));

        if (str_starts_with($name, '/') || in_array('..', $segments, true)) {
            return false;
        }

        return ! in_array($segments[0], ['WEB-INF', 'META-INF'], true);
    }
}
