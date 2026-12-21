<?php
/**
 * @copyright Copyright (c) PutYourLightsOn
 */

namespace PutYourLightsOn\Datastar;

final class Assets
{
    public const VERSION = '1.0.5';
    public const SOURCE = __DIR__ . '/../resources/js/' . self::VERSION;
    public const DIRECTORY = 'datastar/' . self::VERSION;
    public const PUBLIC_PATH = 'vendor/putyourlightson/craft-datastar/' . self::DIRECTORY;

    public static function script(bool $aliased): string
    {
        return asset(self::PUBLIC_PATH . ($aliased ? '/datastar-aliased.js' : '/datastar.js'));
    }
}
