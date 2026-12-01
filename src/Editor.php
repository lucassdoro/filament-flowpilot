<?php

namespace LucasDoro\FlowPilot;

use Illuminate\Support\Str;

class Editor
{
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
        return trim(config('flowpilot.path'), '/');
    }

    public static function language(): string
    {
        return Str::of(app()->getLocale())->replace('_', '-')->lower()->toString();
    }
}
