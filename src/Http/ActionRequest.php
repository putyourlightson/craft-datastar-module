<?php
/**
 * @copyright Copyright (c) PutYourLightsOn
 */

namespace PutYourLightsOn\Datastar\Http;

use CraftCms\Cms\Route\Routes;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Pipeline;
use Illuminate\Routing\Router;
use PutYourLightsOn\Datastar\Http\Controllers\StreamController;
use starfederation\datastar\Consts;
use Symfony\Component\HttpFoundation\Response;

readonly class ActionRequest
{
    public function __construct(
        private Application $app,
        private Router $router,
        private Routes $routes,
    ) {
    }

    public function readSignals(): array
    {
        $request = $this->app->make('request');
        $input = in_array($request->getMethod(), ['GET', 'DELETE'], true)
            ? $request->query->all()[Consts::DATASTAR_KEY] ?? null
            : $request->getContent();

        $signals = is_string($input) ? json_decode($input, true) : null;

        return is_array($signals) ? $signals : [];
    }

    public function run(string $path, array $params = [], bool $acceptJson = true): Response
    {
        $original = $this->app->make('request');
        $path = trim($path, '/');
        abort_unless(preg_match('/\A[a-z0-9_-]+(?:\/[a-z0-9_-]+)*\z/iD', $path), 400);

        $isCp = $original->isCpRequest();
        $prefix = $isCp ? $this->routes->cpActionTriggerUriPrefix() : $this->routes->actionTriggerUriPrefix();
        $uri = $original->getSchemeAndHttpHost() . $original->getBaseUrl() . '/' . $this->routes->joinRoutePrefix([$prefix, $path]);
        $subrequest = Request::create(
            $uri,
            $original->getMethod(),
            cookies: $original->cookies->all(),
            files: $original->files->all(),
            server: $original->server->all(),
            content: $original->getContent(),
        );
        $subrequest->headers->replace($original->headers->all());
        $subrequest->setUserResolver($original->getUserResolver());
        if ($original->hasSession()) {
            $subrequest->setLaravelSession($original->session());
        }
        if ($acceptJson) {
            $subrequest->headers->set('Accept', 'application/json');
        }

        $subrequest->query->replace($original->query->all());
        $subrequest->request->replace($original->request->all());
        if ($original->isJson()) {
            $subrequest->json()->replace($original->json()->all());
        }
        $subrequest->merge($params);

        $route = clone $this->router->getRoutes()->match($subrequest);
        $route->flushController();
        abort_if($route->isFallback || $route->getControllerClass() === StreamController::class, 404);
        $subrequest->setRouteResolver(fn() => $route);

        // The outer request has already run its route middleware. Run any additional middleware
        // on the target route, including authorization and model binding for that action.
        $outer = $original->route();
        $middleware = $this->router->gatherRouteMiddleware($route);
        if ($outer !== null) {
            $alreadyRun = $this->router->gatherRouteMiddleware($outer);
            // Route parameters and model binding belong to each route.
            $middleware = array_values(array_diff($middleware, array_diff($alreadyRun, [SubstituteBindings::class])));
        }

        $this->app->instance('request', $subrequest);
        try {
            return (new Pipeline($this->app))
                ->send($subrequest)
                ->through($middleware)
                ->then(fn(Request $request): Response => $this->router->prepareResponse($request, $route->run()));
        } finally {
            $this->app->instance('request', $original);
        }
    }
}
