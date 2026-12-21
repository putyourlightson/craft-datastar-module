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
class PatchSignalsNode extends Node
{
    /**
     * @uses Sse::patchSignals()
     */
    public function compile(Compiler $compiler): void
    {
        $signals = $this->getNode('signals');
        $options = $this->hasNode('options') ? $this->getNode('options') : null;

        $compiler
            ->addDebugInfo($this)
            ->write("\$signals = ")
            ->subcompile($signals)
            ->raw(";\n")
            ->write("\$options = ");

        if ($options) {
            $compiler->subcompile($options);
        } else {
            $compiler->raw('[]');
        }

        $compiler
            ->raw(";\n")
            ->write("\\app(\\" . Sse::class . "::class)->patchSignals(\$signals, \$options);\n");
    }
}
