<?php

namespace LucasDoro\FlowPilot\Concerns;

use Closure;

trait HasPreviewHeight
{
    protected int|Closure $previewHeight = 320;

    public function previewHeight(int|Closure $height): static
    {
        $this->previewHeight = $height;

        return $this;
    }

    public function getPreviewHeight(): int
    {
        return (int) $this->evaluate($this->previewHeight);
    }
}
