<?php

use LucasDoro\FlowPilot\Diagram;
use LucasDoro\FlowPilot\Tests\Fixtures\DiagramView;

use function Pest\Livewire\livewire;

it('shows the diagram as an image', function () {
    $svg = diagramSvg('<script>alert(1)</script>');

    livewire(DiagramView::class, ['diagram' => $svg, 'height' => 480])
        ->assertSeeHtml('src="'.Diagram::toDataUri($svg).'"')
        ->assertSeeHtml('max-height: 480px')
        ->assertDontSeeHtml('<script>alert(1)</script>');
});

it('shows a placeholder without a diagram', function (?string $diagram) {
    livewire(DiagramView::class, ['diagram' => $diagram])
        ->assertSee('No diagram yet.')
        ->assertDontSeeHtml('data:image/svg+xml');
})->with([
    'empty' => [null],
    'not a diagram' => ['<p>hello</p>'],
]);
