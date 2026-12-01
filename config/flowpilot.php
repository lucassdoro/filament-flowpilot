<?php

return [

    /*
    |--------------------------------------------------------------------------
    | draw.io release
    |--------------------------------------------------------------------------
    |
    | Leave these empty to install the release this version of FlowPilot was
    | tested with, so package updates keep the editor current. To pin another
    | release, set its version and the SHA-256 checksum of its draw.war.
    |
    */

    'version' => env('FLOWPILOT_DRAWIO_VERSION'),

    'checksum' => env('FLOWPILOT_DRAWIO_CHECKSUM'),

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
