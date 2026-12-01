<?php

return [

    /*
    |--------------------------------------------------------------------------
    | draw.io release
    |--------------------------------------------------------------------------
    |
    | The release that `php artisan flowpilot:install` downloads. When you
    | change the version, update the SHA-256 checksum of its draw.war too.
    |
    */

    'version' => '32.7.10',

    'checksum' => '104ca6c64479a0306b9e0d6c53df1e6f76de287758bd616b1cb0d2c29ae95ac3',

    'download_url' => 'https://github.com/jgraph/drawio/releases/download/v{version}/draw.war',

    /*
    |--------------------------------------------------------------------------
    | Editor location
    |--------------------------------------------------------------------------
    |
    | The editor is installed in this folder, relative to the public directory.
    | Set FLOWPILOT_EDITOR_URL to load it from somewhere else instead, such as
    | your own draw.io server or https://embed.diagrams.net.
    |
    */

    'path' => 'vendor/flowpilot/drawio',

    'url' => env('FLOWPILOT_EDITOR_URL'),

    /*
    |--------------------------------------------------------------------------
    | Stealth mode
    |--------------------------------------------------------------------------
    |
    | Keeps the editor from reaching any outside server. Turn it off to show
    | the template gallery. Some optional features, such as Google Fonts or
    | images inserted by URL, can then load from outside when users pick them.
    |
    */

    'stealth' => env('FLOWPILOT_STEALTH', true),

];
