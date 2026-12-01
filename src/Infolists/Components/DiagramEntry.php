<?php

namespace LucasDoro\FlowPilot\Infolists\Components;

use Filament\Infolists\Components\Entry;
use LucasDoro\FlowPilot\Concerns\HasPreviewHeight;

class DiagramEntry extends Entry
{
    use HasPreviewHeight;

    protected string $view = 'flowpilot::infolists.components.diagram-entry';
}
