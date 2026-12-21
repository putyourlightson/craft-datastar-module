<?php
/**
 * @copyright Copyright (c) PutYourLightsOn
 */

namespace PutYourLightsOn\Datastar;

use CraftCms\Cms\Twig\Twig;
use CraftCms\Cms\View\Events\ViewAssetsRendering;
use CraftCms\Cms\View\HtmlStack;
use CraftCms\Cms\View\TemplateManager;
use CraftCms\Cms\View\TemplateMode;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Override;
use PutYourLightsOn\Datastar\Http\Middleware\HandleDatastarDumps;
use PutYourLightsOn\Datastar\Twig\DatastarTwigExtension;
use PutYourLightsOn\Datastar\Twig\StreamRenderer;

class DatastarServiceProvider extends ServiceProvider
{
    public function __construct(Application $app, private readonly bool $siteOnly = false)
    {
        parent::__construct($app);
    }

    #[Override]
    public function register(): void
    {
        $this->app->singletonIf(Settings::class, fn() => new Settings(config('craft.datastar', [])));
    }

    public function boot(Twig $twig, TemplateManager $templates): void
    {
        $twig->registerExtension(new DatastarTwigExtension(), $this->siteOnly ? TemplateMode::Site : null);
        $templates->extend('datastar', fn(Application $app) => $app->make(StreamRenderer::class));

        Event::listen(ViewAssetsRendering::class, function(): void {
            $cp = TemplateMode::get() === TemplateMode::Cp;
            if ((!$cp || !$this->siteOnly) && $this->app->make(Settings::class)->registerScript) {
                $this->app->make(HtmlStack::class)->jsFile(Assets::script($cp), ['type' => 'module']);
            }
        });

        $this->publishes([
            Assets::SOURCE => public_path(Assets::PUBLIC_PATH),
            __DIR__ . '/../config/datastar.php' => config_path('craft/datastar.php'),
        ], 'datastar');

        $this->app['router']->pushMiddlewareToGroup('craft.web', HandleDatastarDumps::class);
        if (!$this->siteOnly) {
            $this->app['router']->pushMiddlewareToGroup('craft.cp', HandleDatastarDumps::class);
        }

        $this->loadRoutesFrom(__DIR__ . '/../routes/actions.php');
    }
}
