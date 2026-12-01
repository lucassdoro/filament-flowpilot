<?php

use LucasDoro\FlowPilot\Tests\TestCase;

uses(TestCase::class)->in(__DIR__);

function diagramSvg(string $label = 'Start'): string
{
    $content = htmlspecialchars('<mxfile><diagram id="a" name="Page-1">'.$label.'</diagram></mxfile>', ENT_QUOTES);

    return '<svg xmlns="http://www.w3.org/2000/svg" width="120px" height="60px" content="'.$content.'"><text>'.$label.'</text></svg>';
}
