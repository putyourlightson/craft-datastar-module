<?php
/**
 * @copyright Copyright (c) PutYourLightsOn
 */

namespace PutYourLightsOn\Datastar\Twig\Variables;

use PutYourLightsOn\Datastar\Http\ActionRequest;
use PutYourLightsOn\Datastar\Support\Action;
use PutYourLightsOn\Datastar\Support\InteractsWithSse;
use Symfony\Component\HttpFoundation\Response;

class Datastar
{
    use InteractsWithSse;

    /**
     * Returns a Datastar `@get` action.
     */
    public function get(string $route, array $variables = [], array|string $options = []): string
    {
        return Action::getAction('get', $route, $variables, $options);
    }

    /**
     * Returns a Datastar `@query` action.
     */
    public function query(string $route, array $variables = [], array|string $options = []): string
    {
        return Action::getAction('query', $route, $variables, $options);
    }

    /**
     * Returns a Datastar `@post` action.
     */
    public function post(string $route, array $variables = [], array|string $options = []): string
    {
        return Action::getAction('post', $route, $variables, $options);
    }

    /**
     * Returns a Datastar `@put` action.
     */
    public function put(string $route, array $variables = [], array|string $options = []): string
    {
        return Action::getAction('put', $route, $variables, $options);
    }

    /**
     * Returns a Datastar `@patch` action.
     */
    public function patch(string $route, array $variables = [], array|string $options = []): string
    {
        return Action::getAction('patch', $route, $variables, $options);
    }

    /**
     * Returns a Datastar `@delete` action.
     */
    public function delete(string $route, array $variables = [], array|string $options = []): string
    {
        return Action::getAction('delete', $route, $variables, $options);
    }

    /**
     * Reads and returns the signals passed into the request.
     */
    public function readSignals(): array
    {
        return app(ActionRequest::class)->readSignals();
    }

    /**
     * Runs an action and returns the response.
     */
    public function runAction(string $route, array $params = []): Response
    {
        return app(ActionRequest::class)->run($route, $params);
    }

    /**
     * Sets server sent event options.
     */
    public function setSseEventOptions(array $options = []): void
    {
        $this->sse()->setSseEventOptions($options);
    }
}
