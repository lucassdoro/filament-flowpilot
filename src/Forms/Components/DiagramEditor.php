<?php

namespace LucasDoro\FlowPilot\Forms\Components;

use Closure;
use Filament\Forms\Components\Field;
use LucasDoro\FlowPilot\Concerns\HasPreviewHeight;
use LucasDoro\FlowPilot\Diagram;
use LucasDoro\FlowPilot\Editor;

class DiagramEditor extends Field
{
    use HasPreviewHeight;

    protected string $view = 'flowpilot::forms.components.diagram-editor';

    protected function setUp(): void
    {
        parent::setUp();

        $this->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
            if (filled($value) && ! Diagram::isValid($value)) {
                $fail(__('flowpilot::flowpilot.invalid'));
            }
        });
    }

    public function getEditorUrl(): string
    {
        return Editor::url();
    }

    public function isEditorAvailable(): bool
    {
        return Editor::isAvailable();
    }
}
