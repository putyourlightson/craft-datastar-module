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
class LocationNode extends Node
{
    /**
     * @uses Sse::location()
     */
    public function compile(Compiler $compiler): void
    {
        $uri = $this->getNode('uri');
        $options = $this->hasNode('options') ? $this->getNode('options') : null;

        $compiler
            ->addDebugInfo($this)
            ->write("\$uri = ")
            ->subcompile($uri)
            ->raw(";\n")
            ->write("\$options = ");

        if ($options) {
            $compiler->subcompile($options);
        } else {
            $compiler->raw('[]');
        }

        $compiler
            ->raw(";\n")
            ->write("\\app(\\" . Sse::class . "::class)->location(\$uri, \$options);\n");
    }
}
