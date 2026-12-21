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
class RemoveElementsNode extends Node
{
    /**
     * @uses Sse::removeElements()
     */
    public function compile(Compiler $compiler): void
    {
        $selector = $this->getNode('selector');
        $options = $this->hasNode('options') ? $this->getNode('options') : null;

        $compiler
            ->addDebugInfo($this)
            ->write("\$selector = ")
            ->subcompile($selector)
            ->raw(";\n")
            ->write("\$options = ");

        if ($options) {
            $compiler->subcompile($options);
        } else {
            $compiler->raw('[]');
        }

        $compiler
            ->raw(";\n")
            ->write("\\app(\\" . Sse::class . "::class)->removeElements(\$selector, \$options);\n");
    }
}
