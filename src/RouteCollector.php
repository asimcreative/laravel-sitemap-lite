<?php

declare(strict_types=1);

namespace AsimCreative\SitemapLite;

use Illuminate\Routing\Redirector;
use Illuminate\Routing\RedirectController;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\Str;

/**
 * Turns GET routes without required parameters into sitemap URLs.
 *
 * Routes can opt in or out with the ->sitemap() macro:
 *
 *     Route::view('/pricing', 'pricing')->sitemap(['priority' => 0.9, 'changefreq' => 'monthly']);
 *     Route::view('/thanks', 'thanks')->sitemap(false);
 */
final class RouteCollector
{
    public const ACTION_KEY = 'sitemap';

    /**
     * @param  array<string, mixed>  $config  The sitemap-lite.routes config
     */
    public function __construct(
        private readonly Router $router,
        private readonly array $config,
    ) {}

    /**
     * Register Route::...->sitemap($options).
     */
    public static function registerMacro(): void
    {
        if (Route::hasMacro('sitemap')) {
            return;
        }

        Route::macro('sitemap', function (array|bool|float $options = true): Route {
            /** @var Route $this */
            $this->action[RouteCollector::ACTION_KEY] = is_float($options) ? ['priority' => $options] : $options;

            return $this;
        });
    }

    /**
     * @return list<Url>
     */
    public function urls(): array
    {
        if (! ($this->config['enabled'] ?? true)) {
            return [];
        }

        $urls = [];

        foreach ($this->router->getRoutes()->getRoutes() as $route) {
            $url = $this->urlFor($route);

            if ($url !== null) {
                $urls[] = $url;
            }
        }

        return $urls;
    }

    private function urlFor(Route $route): ?Url
    {
        $marker = $route->getAction(self::ACTION_KEY);

        if ($marker === false) {
            return null;
        }

        if (($this->config['mode'] ?? 'all') === 'marked' && $marker === null) {
            return null;
        }

        $path = $this->path($route);

        if ($path === null || ($marker === null && $this->excluded($route, $path))) {
            return null;
        }

        $url = Url::make($path);

        if (is_array($marker)) {
            $url->lastModified($marker['lastmod'] ?? null)
                ->changeFrequency($marker['changefreq'] ?? null)
                ->priority(isset($marker['priority']) ? (float) $marker['priority'] : null);
        }

        return $url;
    }

    /**
     * The URL path, or null when the route cannot be listed.
     */
    private function path(Route $route): ?string
    {
        if ($route->isFallback || ! in_array('GET', $route->methods(), true)) {
            return null;
        }

        // Route::redirect() and Route::permanentRedirect() point elsewhere.
        $uses = $route->getAction('uses');
        $uses = is_string($uses) ? ltrim($uses, '\\') : null;

        if ($uses !== null && (str_starts_with($uses, RedirectController::class) || str_starts_with($uses, Redirector::class))) {
            return null;
        }

        // Optional parameters are dropped: /blog/{page?} becomes /blog.
        $uri = preg_replace('#/?\{[^}]+\?\}#', '', $route->uri()) ?? $route->uri();

        if (str_contains($uri, '{')) {
            return null;
        }

        $uri = '/'.ltrim($uri, '/');
        $domain = $route->getDomain();

        if ($domain === null || $domain === '') {
            return $uri;
        }

        if (str_contains($domain, '{')) {
            return null;
        }

        $scheme = $route->secure() ? 'https' : (parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https');

        return $scheme.'://'.$domain.($uri === '/' ? '/' : $uri);
    }

    private function excluded(Route $route, string $path): bool
    {
        $uri = ltrim((string) (parse_url($path, PHP_URL_PATH) ?? $path), '/');
        $uri = $uri === '' ? '/' : $uri;

        foreach ((array) ($this->config['exclude_uris'] ?? []) as $pattern) {
            if (Str::is(ltrim((string) $pattern, '/') ?: '/', $uri)) {
                return true;
            }
        }

        $name = $route->getName();

        if ($name !== null) {
            foreach ((array) ($this->config['exclude_names'] ?? []) as $pattern) {
                if (Str::is((string) $pattern, $name)) {
                    return true;
                }
            }
        }

        $blocked = array_map('strval', (array) ($this->config['exclude_middleware'] ?? []));

        foreach ($route->gatherMiddleware() as $middleware) {
            if (! is_string($middleware)) {
                continue;
            }

            if (in_array(Str::before($middleware, ':'), $blocked, true) || in_array($middleware, $blocked, true)) {
                return true;
            }
        }

        return false;
    }
}
