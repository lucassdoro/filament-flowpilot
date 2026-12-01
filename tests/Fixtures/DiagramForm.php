<?php

namespace LucasDoro\FlowPilot\Tests\Fixtures;

use Closure;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Livewire\Component;
use LucasDoro\FlowPilot\Forms\Components\DiagramEditor;

class DiagramForm extends Component implements HasSchemas
{
    use InteractsWithSchemas;

    public static ?Closure $configureField = null;

    public ?array $data = [];

    public ?string $saved = null;

    public function mount(?string $diagram = null): void
    {
        $this->form->fill(['diagram' => $diagram]);
    }

    public function form(Schema $schema): Schema
    {
        $field = DiagramEditor::make('diagram');

        if (static::$configureField) {
            $field = call_user_func(static::$configureField, $field) ?? $field;
        }

        return $schema->components([$field])->statePath('data');
    }

    public function save(): void
    {
        $this->saved = $this->form->getState()['diagram'];
    }

    public function render(): string
    {
        return '<div>{{ $this->form }}</div>';
    }
}
