<?php

namespace LucasDoro\FlowPilot;

class Diagram
{
    public static function isValid(mixed $value): bool
    {
        if (! is_string($value)) {
            return false;
        }

        $svg = ltrim($value);

        return str_starts_with($svg, '<svg') && str_contains($svg, 'content=');
    }

    public static function toDataUri(string $svg): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
