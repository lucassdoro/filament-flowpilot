<?php

namespace LucasDoro\FlowPilot\Tests\Fixtures;

use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Livewire\Component;
use LucasDoro\FlowPilot\Infolists\Components\DiagramEntry;

class DiagramView extends Component implements HasSchemas
{
    use InteractsWithSchemas;

    public ?string $diagram = null;

    public int $height = 320;

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->state(['diagram' => $this->diagram])
            ->components([
                DiagramEntry::make('diagram')->previewHeight($this->height),
            ]);
    }

    public function render(): string
    {
        return '<div>{{ $this->infolist }}</div>';
    }
}
