<?php

use LucasDoro\FlowPilot\Tests\Fixtures\DiagramForm;

use function Pest\Livewire\livewire;

afterEach(function () {
    DiagramForm::$configureField = null;
});

it('renders the editor button and loads the alpine component', function () {
    $this->installEditor();

    livewire(DiagramForm::class)
        ->assertSee('Draw diagram')
        ->assertSee('No diagram yet.')
        ->assertSeeHtml('diagramEditorFormComponent')
        ->assertSeeHtml('js/lucassdoro/filament-flowpilot/components/diagram-editor.js')
        ->assertSeeHtml('vendor\/flowpilot\/drawio\/index.html?embed=1');
});

it('fills and saves the diagram', function () {
    $this->installEditor();
    $svg = diagramSvg();

    livewire(DiagramForm::class, ['diagram' => $svg])
        ->assertSet('data.diagram', $svg)
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('saved', $svg);
});

it('saves an empty diagram as null', function () {
    livewire(DiagramForm::class)
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('saved', null);
});

it('rejects content that is not a diagram', function () {
    livewire(DiagramForm::class)
        ->set('data.diagram', '<script>alert(1)</script>')
        ->call('save')
        ->assertHasErrors(['data.diagram'])
        ->assertSet('saved', null);
});

it('asks to install the editor when it is missing', function () {
    livewire(DiagramForm::class)
        ->assertSee('php artisan flowpilot:install')
        ->assertDontSee('Draw diagram');
});

it('hides the edit controls when disabled', function () {
    $this->installEditor();
    DiagramForm::$configureField = fn ($field) => $field->disabled();

    livewire(DiagramForm::class, ['diagram' => diagramSvg()])
        ->assertDontSee('Edit diagram')
        ->assertDontSee('php artisan flowpilot:install');
});

it('uses the translated labels', function () {
    $this->installEditor();
    app()->setLocale('pt_BR');

    livewire(DiagramForm::class)->assertSee('Desenhar diagrama');
});
