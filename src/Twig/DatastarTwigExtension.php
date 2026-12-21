<?php
/**
 * @copyright Copyright (c) PutYourLightsOn
 */

namespace PutYourLightsOn\Datastar\Twig;

use PutYourLightsOn\Datastar\Twig\TokenParsers\ExecuteScriptTokenParser;
use PutYourLightsOn\Datastar\Twig\TokenParsers\LocationTokenParser;
use PutYourLightsOn\Datastar\Twig\TokenParsers\PatchElementsTokenParser;
use PutYourLightsOn\Datastar\Twig\TokenParsers\PatchSignalsTokenParser;
use PutYourLightsOn\Datastar\Twig\TokenParsers\RemoveElementsTokenParser;
use PutYourLightsOn\Datastar\Twig\TokenParsers\SleepTokenParser;
use PutYourLightsOn\Datastar\Twig\Variables\Datastar;
use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;

class DatastarTwigExtension extends AbstractExtension implements GlobalsInterface
{
    /**
     * @inheritdoc
     */
    public function getGlobals(): array
    {
        return [
            'datastar' => new Datastar(),
        ];
    }

    /**
     * @inheritdoc
     */
    public function getTokenParsers(): array
    {
        return [
            new PatchElementsTokenParser(),
            new RemoveElementsTokenParser(),
            new PatchSignalsTokenParser(),
            new ExecuteScriptTokenParser(),
            new LocationTokenParser(),
            new SleepTokenParser(),
        ];
    }
}
