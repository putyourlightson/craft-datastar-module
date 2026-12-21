<?php

use CraftCms\Cms\Cms;
use CraftCms\Cms\Plugin\Plugins;
use CraftCms\Cms\View\Events\TemplateRendered;
use CraftCms\Cms\View\HtmlStack;
use CraftCms\Cms\View\TemplateMode;
use CraftCms\Cms\View\TemplateRoots;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use PutYourLightsOn\Datastar\Assets;
use PutYourLightsOn\Datastar\Data\ActionConfig;
use PutYourLightsOn\Datastar\DatastarServiceProvider;
use PutYourLightsOn\Datastar\Settings;
use PutYourLightsOn\Datastar\Sse;
use PutYourLightsOn\Datastar\Support\Action;
use PutYourLightsOn\Datastar\Twig\Variables\Datastar;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Twig\Error\SyntaxError;

final class DatastarTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $project = getenv('DATASTAR_TEST_PROJECT') ?: getcwd();
        $app = require $project . '/bootstrap/app.php';
        $app->instance('request', Request::create('http://datastar-tests.test'));
        $errorHandler = get_error_handler();
        $exceptionHandler = get_exception_handler();
        $app->make(ConsoleKernel::class)->bootstrap();
        // Keep PHPUnit's handlers active after Craft and Laravel bootstrap.
        while (get_error_handler() !== null && get_error_handler() !== $errorHandler) {
            restore_error_handler();
        }
        while (get_exception_handler() !== null && get_exception_handler() !== $exceptionHandler) {
            restore_exception_handler();
        }
        if (getenv('DATASTAR_TEST_STANDALONE')) {
            $app->register(DatastarServiceProvider::class);
        } else {
            self::assertTrue(app(Plugins::class)->isPluginInstalled('datastar'));
        }
        TemplateMode::set(TemplateMode::Site);
        app(TemplateRoots::class)->register(TemplateMode::Site, 'datastar-tests', __DIR__ . '/../templates');
    }

    public static function methods(): array
    {
        return array_map(fn(string $method): array => [$method], ['get', 'query', 'post', 'put', 'patch', 'delete']);
    }

    #[DataProvider('methods')]
    public function testActionMethods(string $method): void
    {
        app('request')->setLaravelSession(app('session.store'));
        app('request')->session()->regenerateToken();

        $action = new Datastar()->$method('test', ['x' => 1], ['foo' => 'bar']);
        self::assertStringStartsWith("@$method(", $action);
        self::assertStringContainsString('"foo":"bar"', $action);
        self::assertSame($method !== 'get', str_contains($action, 'X-CSRF-TOKEN'));

        $url = Action::getUrl('test', ['x' => 1, 'y' => 'string', 'z' => true]);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $config = ActionConfig::decode($query['config'], app(Settings::class));
        self::assertSame('test', $config->route);
        self::assertSame(['x' => 1, 'y' => 'string', 'z' => true], $config->params);
    }

    public function testStringOptions(): void
    {
        $options = '{foo: "bar"}';
        self::assertStringContainsString($options, Action::getAction('get', 'test', [], $options));
    }

    public static function invalidParams(): array
    {
        return [
            'signals key' => [['signals' => 1]],
            'object' => [['object' => new stdClass()]],
            'later nested array' => [['first' => [], 'second' => ['signals' => []]]],
        ];
    }

    #[DataProvider('invalidParams')]
    public function testInvalidActionConfig(array $params): void
    {
        $config = new ActionConfig(1, 'test', $params);
        $this->expectException(SyntaxError::class);
        $config->encode(app(Settings::class));
    }

    public function testAssetVersion(): void
    {
        self::assertFileExists(Assets::SOURCE . '/datastar.js');
        self::assertFileExists(Assets::SOURCE . '/datastar-aliased.js');
        self::assertFileEquals(Assets::SOURCE . '/datastar.js', public_path(Assets::PUBLIC_PATH . '/datastar.js'));
        $html = app(HtmlStack::class)->bodyEndHtml();
        self::assertStringContainsString('/' . Assets::PUBLIC_PATH . '/datastar.js', $html);
        self::assertStringContainsString('type="module"', $html);
        if (getenv('DATASTAR_TEST_STANDALONE')) {
            TemplateMode::set(TemplateMode::Cp);
            self::assertStringContainsString('/' . Assets::PUBLIC_PATH . '/datastar-aliased.js', app(HtmlStack::class)->bodyEndHtml());
        }
    }

    public static function templates(): array
    {
        return [
            ['html', 'data: elements <div>test</div>'],
            ['sse', 'data: elements <div>test</div>'],
            ['mixed', 'data: elements <div>test</div>'],
            ['remove', 'data: mode remove'],
        ];
    }

    #[DataProvider('templates')]
    public function testPatchTemplates(string $template, string $event): void
    {
        app(Sse::class)->renderTemplate('datastar-tests/' . $template);
        self::assertStringContainsString($event, app(Sse::class)->getEventOutput());
    }

    public static function templateRequests(): array
    {
        $signals = '{"message":"from request"}';

        return [
            'GET query string' => ['GET', '&datastar=' . urlencode($signals), null],
            'QUERY JSON body' => ['QUERY', '', $signals],
        ];
    }

    #[DataProvider('templateRequests')]
    public function testTemplateRequestsStreamEventsAndSignals(string $method, string $query, ?string $body): void
    {
        $rendered = false;
        Event::listen(TemplateRendered::class, function(TemplateRendered $event) use (&$rendered): void {
            $rendered = $event->template === 'datastar-tests/request';
        });
        $response = app(HttpKernel::class)->handle(Request::create(
            Action::getUrl('datastar-tests/request') . $query,
            $method,
            server: ['HTTP_DATASTAR_REQUEST' => 'true', 'HTTP_ACCEPT' => 'text/event-stream', 'CONTENT_TYPE' => 'application/json'],
            content: $body,
        ));
        self::assertInstanceOf(StreamedResponse::class, $response);
        self::assertStringStartsWith('text/event-stream', $response->headers->get('Content-Type'));

        $parts = [];
        ob_start(function(string $part) use (&$parts): string {
            $parts[] = $part;
            return '';
        });
        try {
            $response->sendContent();
        } finally {
            ob_end_clean();
        }
        self::assertTrue($rendered);
        $body = implode('', $parts);
        self::assertStringContainsString('data: elements <div>from request</div>', $body);
        self::assertStringContainsString('data: signals {"ready":true}', $body);
        self::assertCount(1, array_filter($parts, fn(string $part): bool => str_contains($part, 'data: signals')));
    }

    public function testAnUnsignedRequestIsRejected(): void
    {
        $request = Request::create('/' . Cms::config()->routing->actionTrigger . '/datastar-module?config=invalid');
        self::assertSame(400, app(HttpKernel::class)->handle($request)->getStatusCode());
    }

    public function testAnonymousUsersCannotAccessTheControlPanelStream(): void
    {
        $routing = Cms::config()->routing;
        $cp = '/' . $routing->cpTrigger . '/' . $routing->actionTrigger;
        $url = str_replace('/' . $routing->actionTrigger, $cp, Action::getUrl('datastar-tests/request'));
        $response = app(HttpKernel::class)->handle(Request::create($url, server: ['HTTP_ACCEPT' => 'application/json']));

        self::assertContains($response->getStatusCode(), [401, 403]);
    }

    public static function actionRequests(): array
    {
        return [['POST'], ['QUERY']];
    }

    #[DataProvider('actionRequests')]
    public function testActionDispatchUsesTargetMiddlewareAndParameters(string $method): void
    {
        $trigger = Cms::config()->routing->actionTrigger;
        $path = "$trigger/datastar-test-action";
        Route::match([$method], $path, fn(Request $request) => response()->json([
            'method' => $request->getMethod(),
            'received' => $request->input('message'),
            'requestPath' => $request->path(),
        ]))->middleware(DatastarTestActionMiddleware::class);
        app('router')->getRoutes()->refreshNameLookups();

        $url = Action::getUrl("$trigger/datastar-test-action", ['message' => 'signed']);
        $request = Request::create(
            $url,
            $method,
            server: ['HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'application/json'],
            content: '{"message":"body"}',
        );
        $response = app(HttpKernel::class)->handle($request);
        self::assertSame(200, $response->getStatusCode(), (string) $response->getContent());
        self::assertSame(['method' => $method, 'received' => 'signed', 'requestPath' => $path], $response->getData(true));
        self::assertSame($request, request());
    }
}

final class DatastarTestActionMiddleware
{
    public function handle(Request $request, Closure $next): mixed
    {
        abort_if($request->input('message') !== 'signed', 403);
        return $next($request);
    }
}
