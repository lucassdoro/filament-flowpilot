<?php

use LucasDoro\FlowPilot\Diagram;
use LucasDoro\FlowPilot\Editor;

it('points to the installed editor in embed mode with external services off', function () {
    $url = Editor::url();
    parse_str(parse_url($url, PHP_URL_QUERY), $query);

    expect($url)->toStartWith(asset('vendor/flowpilot/drawio/index.html').'?')
        ->and($query)->toMatchArray([
            'embed' => '1',
            'proto' => 'json',
            'stealth' => '1',
            'lang' => 'en',
        ]);
});

it('can leave stealth mode to show the template gallery', function () {
    config(['flowpilot.stealth' => false]);
    parse_str(parse_url(Editor::url(), PHP_URL_QUERY), $query);

    expect($query['stealth'])->toBe('0');
});

it('uses a custom editor url when configured', function () {
    config(['flowpilot.url' => 'https://embed.diagrams.net/?ui=min']);

    expect(Editor::url())->toStartWith('https://embed.diagrams.net/?ui=min&embed=1')
        ->and(Editor::isAvailable())->toBeTrue();
});

it('passes the app locale to the editor in a form draw.io has', function (string $locale, string $language) {
    app()->setLocale($locale);

    expect(Editor::language())->toBe($language);
})->with([
    ['pt_BR', 'pt-br'],
    ['zh_TW', 'zh-tw'],
    ['es_ES', 'es'],
    ['en', 'en'],
]);

it('uses the bundled release unless another one is pinned', function () {
    expect(Editor::version())->toBe(Editor::VERSION)
        ->and(Editor::checksum())->toBe(Editor::CHECKSUM);

    config(['flowpilot.version' => '30.0.0', 'flowpilot.checksum' => 'abc']);

    expect(Editor::version())->toBe('30.0.0')
        ->and(Editor::checksum())->toBe('abc');
});

it('adds the embed parameters to a custom url without a query string', function () {
    config(['flowpilot.url' => 'https://drawio.example.test']);

    expect(Editor::url())->toStartWith('https://drawio.example.test?embed=1');
});

it('is available only after the editor is installed', function () {
    expect(Editor::isAvailable())->toBeFalse();

    $this->installEditor();

    expect(Editor::isAvailable())->toBeTrue();
});

it('accepts only svg diagrams exported by the editor', function (mixed $value, bool $valid) {
    expect(Diagram::isValid($value))->toBe($valid);
})->with([
    'exported svg' => [diagramSvg(), true],
    'leading whitespace' => ["\n".diagramSvg(), true],
    'svg without diagram' => ['<svg xmlns="http://www.w3.org/2000/svg"></svg>', false],
    'svg with diagram after other markup' => ['<p></p><svg content="x"></svg>', false],
    'raw xml' => ['<mxfile><diagram/></mxfile>', false],
    'null' => [null, false],
    'array' => [['svg'], false],
]);

it('encodes the diagram as a base64 data uri', function () {
    $svg = diagramSvg('Início');

    expect(Diagram::toDataUri($svg))->toBe('data:image/svg+xml;base64,'.base64_encode($svg));
});
