<?php

declare(strict_types=1);

namespace AsimCreative\SitemapLite;

use AsimCreative\SitemapLite\Console\BuildSitemapCommand;
use AsimCreative\SitemapLite\Http\SitemapController;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;

final class SitemapLiteServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/sitemap-lite.php', 'sitemap-lite');

        $this->app->singleton(SitemapBuilder::class, static fn (Application $app): SitemapBuilder => new SitemapBuilder(
            $app->make('router'),
            $app->make('config'),
            $app->make('filesystem'),
        ));

        $this->app->singleton(SitemapCache::class, static fn (Application $app): SitemapCache => new SitemapCache(
            $app->make('cache'),
            $app->make('config'),
            $app->make(SitemapBuilder::class),
        ));

        $this->app->alias(SitemapBuilder::class, 'sitemap-lite');
    }

    public function boot(): void
    {
        RouteCollector::registerMacro();

        $this->registerServingRoutes();

        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../config/sitemap-lite.php' => $this->app->configPath('sitemap-lite.php'),
        ], 'sitemap-lite-config');

        $this->commands([
            BuildSitemapCommand::class,
        ]);
    }

    private function registerServingRoutes(): void
    {
        $config = $this->app->make('config');

        if (! $config->get('sitemap-lite.serve.enabled', false) || $this->app->routesAreCached()) {
            return;
        }

        $path = trim(str_replace('\\', '/', (string) $config->get('sitemap-lite.path', 'sitemap.xml')), '/') ?: 'sitemap.xml';
        $chunk = SitemapBuilder::chunkPath($path, 0);
        $chunkPattern = substr($chunk, 0, strrpos($chunk, '-0')).'-{sitemapPart}'.substr($chunk, strrpos($chunk, '-0') + 2);

        /** @var Router $router */
        $router = $this->app->make('router');

        $router->middleware((array) $config->get('sitemap-lite.serve.middleware', []))->group(static function (Router $router) use ($path, $chunkPattern): void {
            $router->get($path, SitemapController::class)->name('sitemap-lite.index')->sitemap(false);
            $router->get($chunkPattern, SitemapController::class)->where('sitemapPart', '[1-9][0-9]*')->name('sitemap-lite.part')->sitemap(false);
        });
    }
}
