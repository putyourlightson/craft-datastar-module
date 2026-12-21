<?php
/**
 * @copyright Copyright (c) PutYourLightsOn
 */

namespace PutYourLightsOn\Datastar\Support;

use CraftCms\Cms\Site\Sites;
use CraftCms\Cms\Support\Json;
use CraftCms\Cms\Support\Url;
use PutYourLightsOn\Datastar\Data\ActionConfig;
use PutYourLightsOn\Datastar\Settings;

class Action
{
    /**
     * Returns a Datastar action.
     */
    public static function getAction(string $method, string $route, array $params = [], array|string $options = []): string
    {
        $url = self::getUrl($route, $params);
        $args = ['"' . $url . '"'];

        if ($method !== 'get') {
            $options = self::addCsrfToken($options);
        } else {
            $options = is_array($options) ? Json::encode($options) : $options;
        }

        if ($options !== '{}') {
            $args[] = $options;
        }

        $args = implode(', ', $args);

        return '@' . $method . '(' . $args . ')';
    }

    /**
     * Returns a Datastar URL endpoint.
     */
    public static function getUrl(string $route, array $params = []): string
    {
        $config = new ActionConfig(app(Sites::class)->getCurrentSite()->id, $route, $params);

        return Url::actionUrl('datastar-module', [
            'config' => $config->encode(app(Settings::class)),
        ]);
    }

    private static function addCsrfToken(array|string $options): string
    {
        $csrfHeader = 'X-CSRF-TOKEN';
        $token = csrf_token();

        if (is_array($options)) {
            return self::addCsrfToArray($options, $csrfHeader, $token);
        }

        return self::addCsrfToString($options, $csrfHeader, $token);
    }

    private static function addCsrfToArray(array $options, string $csrfHeader, string $token): string
    {
        $headers = $options['headers'] ?? [];
        $headers[$csrfHeader] = $token;
        $options['headers'] = $headers;

        return Json::encode($options);
    }

    private static function addCsrfToString(string $options, string $csrfHeader, string $token): string
    {
        if (preg_match('/headers:\s*\{/i', $options)) {
            return preg_replace(
                '/headers:\s*\{/i',
                'headers: {"' . $csrfHeader . '": "' . $token . '", ',
                $options
            );
        }

        if (preg_match('/}\s*$/', $options)) {
            return preg_replace(
                '/}\s*$/',
                ', headers: {"' . $csrfHeader . '": "' . $token . '"}}',
                $options
            );
        }

        return Json::encode(['headers' => [$csrfHeader => $token]]);
    }
}
