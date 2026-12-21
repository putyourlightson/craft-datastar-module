<?php
/**
 * @copyright Copyright (c) PutYourLightsOn
 */

namespace PutYourLightsOn\Datastar\Twig;

use CraftCms\Cms\Twig\Twig;
use CraftCms\Cms\Twig\TwigRenderer;
use CraftCms\Cms\View\TemplateMode;
use Override;

class StreamRenderer extends TwigRenderer
{
    public function __construct(private readonly Twig $twig)
    {
        parent::__construct($twig);
    }

    #[Override]
    public function renderTemplate(
        string $template,
        array $variables = [],
        ?TemplateMode $templateMode = null,
        ?string $resolvedTemplate = null,
    ): string {
        $output = '';
        // Use Twig's iterator so Datastar tags can send events as the template renders.
        foreach ($this->twig->get($templateMode)->load($template)->stream($variables) as $chunk) {
            $output .= $chunk;
        }

        return $output;
    }
}
