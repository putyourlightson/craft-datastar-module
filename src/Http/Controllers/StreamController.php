<?php
/**
 * @copyright Copyright (c) PutYourLightsOn
 */

namespace PutYourLightsOn\Datastar\Http\Controllers;

use CraftCms\Cms\Route\Routes;
use CraftCms\Cms\Site\Sites;
use Illuminate\Http\Request;
use PutYourLightsOn\Datastar\Data\ActionConfig;
use PutYourLightsOn\Datastar\Http\ActionRequest;
use PutYourLightsOn\Datastar\Settings;
use PutYourLightsOn\Datastar\Sse;
use Symfony\Component\HttpFoundation\Response;

readonly class StreamController
{
    public function __construct(
        private Sse $sse,
        private Sites $sites,
        private Routes $routes,
        private Settings $settings,
        private ActionRequest $actions,
    ) {
    }

    public function __invoke(Request $request): Response
    {
        $token = $request->input('config');
        $config = is_string($token) ? ActionConfig::decode($token, $this->settings) : null;
        abort_if($config === null, 400, 'Submitted data was tampered.');

        $site = $this->sites->getSiteById($config->siteId);
        abort_if($site === null, 404);
        $this->sites->setCurrentSite($site);

        $actionPrefix = $this->routes->actionTriggerUriPrefix() . '/';
        if (str_starts_with(ltrim($config->route, '/'), $actionPrefix)) {
            return $this->actions->run(
                substr(ltrim($config->route, '/'), strlen($actionPrefix)),
                $config->params,
                acceptJson: false,
            );
        }

        return $this->sse->getEventStream(fn() => $this->sse->renderTemplate($config->route, $config->params));
    }
}
