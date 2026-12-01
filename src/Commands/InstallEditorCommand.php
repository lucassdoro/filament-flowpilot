<?php

namespace LucasDoro\FlowPilot\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use LucasDoro\FlowPilot\Editor;
use RuntimeException;
use ZipArchive;

class InstallEditorCommand extends Command
{
    protected $signature = 'flowpilot:install {--force : Reinstall even when this version is already installed}';

    protected $description = 'Download the draw.io editor into the public directory';

    public function handle(): int
    {
        $version = (string) config('flowpilot.version');
        $target = public_path(Editor::path());
        $marker = $target.'/.flowpilot-version';

        if (! $this->option('force') && is_file($marker) && trim(File::get($marker)) === $version) {
            $this->components->info("draw.io {$version} is already installed.");

            return self::SUCCESS;
        }

        $archive = tempnam(sys_get_temp_dir(), 'flowpilot');

        try {
            $this->components->task("Downloading draw.io {$version}", fn () => $this->download($version, $archive));
            $this->verify($archive);
            $this->components->task('Extracting the editor', fn () => $this->extract($archive, $target));
        } catch (RuntimeException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        } finally {
            File::delete($archive);
        }

        File::put($marker, $version);

        $this->components->info('draw.io '.$version.' installed in public/'.Editor::path().'.');

        return self::SUCCESS;
    }

    protected function download(string $version, string $archive): void
    {
        $url = str_replace('{version}', $version, (string) config('flowpilot.download_url'));
        $response = Http::timeout(300)->get($url);

        if ($response->failed()) {
            throw new RuntimeException("Could not download {$url} (HTTP {$response->status()}).");
        }

        File::put($archive, $response->body());
    }

    protected function verify(string $archive): void
    {
        $checksum = config('flowpilot.checksum');

        if (blank($checksum)) {
            $this->components->warn('No checksum configured, skipping verification.');

            return;
        }

        if (! hash_equals(strtolower($checksum), hash_file('sha256', $archive))) {
            throw new RuntimeException('The downloaded file does not match the configured checksum.');
        }
    }

    protected function extract(string $archive, string $target): void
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

        $staging = $target.'.tmp';
        File::deleteDirectory($staging);
        File::ensureDirectoryExists($staging);

        $extracted = $zip->extractTo($staging, $entries);
        $zip->close();

        if (! $extracted || ! is_file($staging.'/index.html')) {
            File::deleteDirectory($staging);

            throw new RuntimeException('The archive does not contain the draw.io editor.');
        }

        File::deleteDirectory($target);
        File::moveDirectory($staging, $target);
    }

    protected function isPublicEntry(string $name): bool
    {
        if (str_contains($name, '..') || str_starts_with($name, '/')) {
            return false;
        }

        return ! str_starts_with($name, 'WEB-INF/') && ! str_starts_with($name, 'META-INF/');
    }
}
