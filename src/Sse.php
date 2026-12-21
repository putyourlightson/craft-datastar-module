<?php
/**
 * @copyright Copyright (c) PutYourLightsOn
 */

namespace PutYourLightsOn\Datastar;

use Illuminate\Container\Attributes\Scoped;
use LogicException;
use PutYourLightsOn\Datastar\Http\ActionRequest;
use PutYourLightsOn\Datastar\Support\SseDumper;
use starfederation\datastar\enums\ElementPatchMode;
use starfederation\datastar\events\EventInterface;
use starfederation\datastar\events\ExecuteScript;
use starfederation\datastar\events\Location;
use starfederation\datastar\events\PatchElements;
use starfederation\datastar\events\PatchSignals;
use starfederation\datastar\events\RemoveElements;
use starfederation\datastar\ServerSentEventGenerator;
use Symfony\Component\ErrorHandler\ErrorRenderer\HtmlErrorRenderer;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\VarDumper\Cloner\VarCloner;
use Symfony\Component\VarDumper\VarDumper;
use Throwable;

use function CraftCms\Cms\t;
use function CraftCms\Cms\template;

#[Scoped]
class Sse
{
    private bool $isSendingStream = false;
    private bool $shouldCloseSession;

    /** @var EventInterface[] */
    private array $sseEvents = [];
    private array $sseEventOptions = [];
    private ?string $sseMethodInProcess = null;

    public function __construct(
        private readonly Settings $settings,
        private readonly ActionRequest $actions,
    ) {
        $this->shouldCloseSession = $this->settings->shouldCloseSession;
    }

    /**
     * Returns an event stream.
     */
    public function getEventStream(?callable $callback = null): StreamedResponse
    {
        return response()->stream(function() use ($callback): void {
            $previousAbort = ignore_user_abort(false);
            $this->isSendingStream = true;
            $request = request();

            try {
                $this->withDumper(function() use ($callback): void {
                    $this->send($this->getEventOutput());
                    if ($callback !== null) {
                        $callback();
                    }
                });
            } catch (Throwable $exception) {
                $this->sendError($exception);
            } finally {
                $this->isSendingStream = false;
                ignore_user_abort((bool) $previousAbort);
                // Laravel saves the session before the stream begins. Persist any updates made
                // by the callback when the caller has opted to keep the session open.
                if (!$this->shouldCloseSession && $request->hasSession()) {
                    $request->session()->save();
                }
            }
        }, 200, ServerSentEventGenerator::headers());
    }

    /**
     * Keeps dump output in the event stream instead of the HTTP response body.
     */
    public function withDumper(callable $callback): mixed
    {
        $cloner = new VarCloner();
        $dumper = new SseDumper($this);
        $handler = VarDumper::setHandler(fn(mixed $value) => $dumper->dump($cloner->cloneVar($value)));
        try {
            return $callback();
        } finally {
            VarDumper::setHandler($handler);
        }
    }

    /**
     * Returns the output of all events as a string.
     */
    public function getEventOutput(bool $reset = true): string
    {
        $data = '';
        foreach ($this->sseEvents as $event) {
            $data .= $event->getOutput();
        }

        if ($reset) {
            $this->resetEvents();
        }

        return $data;
    }

    /**
     * Reads and returns the signals passed into the request.
     */
    public function readSignals(): array
    {
        return $this->actions->readSignals();
    }

    /**
     * Patches elements into the DOM.
     */
    public function patchElements(string $data, array $options = []): static
    {
        $options = $this->patchEventOptions(
            $this->settings->defaultElementOptions,
            $this->sseEventOptions,
            $options,
        );
        $event = new PatchElements($data, $options);

        $this->processEvent($event);

        return $this;
    }

    /**
     * Removes elements from the DOM.
     */
    public function removeElements(string $selector, array $options = []): static
    {
        $options = $this->patchEventOptions(
            $this->settings->defaultElementOptions,
            $this->sseEventOptions,
            $options,
        );
        $event = new RemoveElements($selector, $options);

        $this->processEvent($event);

        return $this;
    }

    /**
     * Patches signals.
     */
    public function patchSignals(array $signals, array $options = []): static
    {
        $options = $this->patchEventOptions(
            $this->settings->defaultSignalOptions,
            $this->sseEventOptions,
            $options,
        );
        $event = new PatchSignals($signals, $options);

        $this->processEvent($event);

        return $this;
    }

    /**
     * Executes JavaScript in the browser.
     */
    public function executeScript(string $script, array $options = []): static
    {
        $options = $this->patchEventOptions(
            $this->settings->defaultExecuteScriptOptions,
            $this->sseEventOptions,
            $options,
        );

        $event = new ExecuteScript($script, $options);

        $this->processEvent($event);

        return $this;
    }

    /**
     * Redirects the browser by setting the location to the provided URI.
     */
    public function location(string $uri, array $options = []): static
    {
        $options = $this->patchEventOptions(
            $this->settings->defaultExecuteScriptOptions,
            $this->sseEventOptions,
            $options,
        );

        $event = new Location($uri, $options);

        $this->processEvent($event);

        return $this;
    }

    /**
     * Renders a template.
     */
    public function renderTemplate(string $template, array $variables = []): static
    {
        $request = request();
        $variables = [$this->settings->signalsVariableName => $this->readSignals(), ...$variables];

        // Raw Datastar signals belong in Twig, not in the input for controller actions.
        $query = $request->query->all();
        $body = $request->json()->all();
        if ($request->isJson()) {
            $request->query->replace([]);
            $request->json()->replace([]);
        }

        try {
            $output = template($template, $variables, renderer: 'datastar');
            if (trim($output) !== '') {
                $this->patchElements($output);
            }
        } finally {
            if ($request->isJson()) {
                $request->query->replace($query);
                $request->json()->replace($body);
            }
        }

        return $this;
    }

    /**
     * Resets the events.
     */
    public function resetEvents(): static
    {
        $this->sseEvents = [];

        return $this;
    }

    /**
     * Sets server sent event options for the current request.
     */
    public function setSseEventOptions(array $options): static
    {
        $this->sseEventOptions = $options;

        return $this;
    }

    /**
     * Sets the server sent event method currently in process.
     */
    public function setSseMethodInProcess(?string $method): static
    {
        $this->sseMethodInProcess = $method;

        return $this;
    }

    /**
     * Determines whether the session should be closed when the event stream begins.
     */
    public function shouldCloseSession(bool $value): static
    {
        $this->shouldCloseSession = $value;

        return $this;
    }

    public function dump(string $output): void
    {
        $this->patchElements($output, [
            'selector' => 'body',
            'mode' => ElementPatchMode::Prepend,
        ]);
    }

    private function sendError(Throwable $exception): void
    {
        report($exception);

        if (config('app.debug')) {
            $html = new HtmlErrorRenderer(true)->render($exception)->getAsString();
            $event = new PatchElements($html);
        } else {
            $message = t('A server error occurred.');
            $event = new ExecuteScript('console.error(' . json_encode($message) . ');');
        }

        $this->send($event->getOutput());
    }

    /**
     * Returns patch event options with null values removed.
     */
    private function patchEventOptions(array ...$optionSets): array
    {
        $options = $this->settings->defaultEventOptions;

        foreach ($optionSets as $optionSet) {
            $options = array_merge($options, $optionSet);
        }

        return array_filter($options, fn($value) => $value !== null);
    }

    /**
     * Processes an event.
     */
    private function processEvent(EventInterface $event): void
    {
        $this->verifySseMethodInProcess($event);

        $this->setSseMethodInProcess(null);
        if ($this->isSendingStream) {
            $this->send($event->getOutput());
        } else {
            $this->sseEvents[] = $event;
        }
    }

    private function send(string $output): void
    {
        if ($output === '') {
            return;
        }

        echo $output;
        if (ob_get_level() > 0) {
            ob_flush();
        }
        flush();
    }

    /**
     * Verifies that another SSE method is not already in process.
     */
    private function verifySseMethodInProcess(EventInterface $event): void
    {
        if ($this->sseMethodInProcess === null) {
            return;
        }

        $sseMethods = [
            PatchElements::class => 'patchElements',
            RemoveElements::class => 'removeElements',
            PatchSignals::class => 'patchSignals',
            ExecuteScript::class => 'executeScript',
        ];

        $method = $sseMethods[$event::class] ?? null;
        if ($method === null) {
            return;
        }

        if ($method !== $this->sseMethodInProcess) {
            $message = 'The SSE method `' . $method . '` cannot be called when `' . $this->sseMethodInProcess . '` is already in process.';
            if ($method === 'patchElements') {
                $message .= ' Ensure that you are not setting or removing signals inside `{% patchelements %}` or `{% executescript %}` tags.';
            }
            throw new LogicException($message);
        }
    }
}
