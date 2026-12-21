<?php
/**
 * @copyright Copyright (c) PutYourLightsOn
 */

namespace PutYourLightsOn\Datastar\Twig\Nodes;

use PutYourLightsOn\Datastar\Sse;
use Twig\Compiler;
use Twig\Node\CaptureNode;

trait CompileWithOptionsTrait
{
    /**
     * Compiles a node with options.
     *
     * @uses Sse::setSseMethodInProcess()
     */
    public function compileWithOptions(Compiler $compiler, string $method): void
    {
        $options = $this->hasNode('options') ? $this->getNode('options') : null;

        $body = new CaptureNode($this->getNode('body'), $this->getTemplateLine());
        $body->setAttribute('raw', true);

        $compiler
            ->addDebugInfo($this)
            ->write("\\app(\\" . Sse::class . "::class)->setSseMethodInProcess('$method');\n")
            ->write("\$content = ")
            ->subcompile($body)
            ->raw("\n")
            ->write("\$options = ");

        if ($options) {
            $compiler->subcompile($options);
        } else {
            $compiler->raw('[]');
        }

        $compiler
            ->raw(";\n")
            ->write("\\app(\\" . Sse::class . "::class)->$method(\$content, \$options);\n");
    }
}
