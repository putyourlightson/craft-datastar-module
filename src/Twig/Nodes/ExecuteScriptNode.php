<?php
/**
 * @copyright Copyright (c) PutYourLightsOn
 */

namespace PutYourLightsOn\Datastar\Twig\Nodes;

use PutYourLightsOn\Datastar\Sse;
use Twig\Attribute\YieldReady;
use Twig\Compiler;
use Twig\Node\Node;

#[YieldReady]
class ExecuteScriptNode extends Node
{
    use CompileWithOptionsTrait;

    /**
     * @uses Sse::executeScript()
     */
    public function compile(Compiler $compiler): void
    {
        $this->compileWithOptions($compiler, 'executeScript');
    }
}
