<?php

namespace LucasDoro\FlowPilot;

use Illuminate\Support\Str;

class Editor
{
    public const VERSION = '32.7.10';

    public const CHECKSUM = '104ca6c64479a0306b9e0d6c53df1e6f76de287758bd616b1cb0d2c29ae95ac3';

    protected const REGIONAL_LANGUAGES = ['pt-br', 'zh-tw'];

    public static function url(): string
    {
        $query = http_build_query([
            'embed' => 1,
            'proto' => 'json',
            'spin' => 1,
            'saveAndExit' => 1,
            'noExitBtn' => 0,
            'stealth' => config('flowpilot.stealth', true) ? 1 : 0,
            'pwa' => 0,
            'lang' => static::language(),
        ]);

        $base = config('flowpilot.url') ?: asset(static::path().'/index.html');

        return $base.(str_contains($base, '?') ? '&' : '?').$query;
    }

    public static function isAvailable(): bool
    {
        if (filled(config('flowpilot.url'))) {
            return true;
        }

        return is_file(public_path(static::path().'/index.html'));
    }

    public static function path(): string
    {
        return trim((string) config('flowpilot.path'), '/');
    }

    public static function version(): string
    {
        return config('flowpilot.version') ?: static::VERSION;
    }

    public static function checksum(): ?string
    {
        if (filled(config('flowpilot.version'))) {
            return config('flowpilot.checksum');
        }

        return static::CHECKSUM;
    }

    public static function language(): string
    {
        $language = Str::of(app()->getLocale())->replace('_', '-')->lower()->toString();

        if (in_array($language, static::REGIONAL_LANGUAGES, true)) {
            return $language;
        }

        return Str::before($language, '-');
    }
}
