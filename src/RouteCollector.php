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
     * URI patterns that are never listed while routes.exclude_sensitive is on
     * (the default), whatever the published config contains.
     */
    public const SENSITIVE_URIS = [
        'admin', 'admin/*', 'administrator', 'administrator/*', 'backend', 'backend/*',
        'cp', 'cp/*', 'panel', 'panel/*', 'nova', 'nova/*', 'filament', 'filament/*',
        'dashboard', 'dashboard/*', 'internal', 'internal/*', 'private', 'private/*',
        'api', 'api/*', 'auth', 'auth/*', 'oauth', 'oauth/*',
        'login', 'login/*', 'logout', 'register', 'register/*', 'signup', 'signin',
        'forgot-password', 'reset-password', 'reset-password/*', 'password', 'password/*',
        'verify-email', 'verify-email/*', 'email/*', 'two-factor*', 'user/*',
        'account', 'account/*', 'profile', 'profile/*', 'settings', 'settings/*',
    ];

    /**
     * Route name patterns that are never listed while routes.exclude_sensitive is on.
     */
    public const SENSITIVE_NAMES = [
        'admin', 'admin.*', 'dashboard', 'dashboard.*', 'login', 'login.*', 'logout', 'register', 'register.*',
        'password.*', 'verification.*', 'two-factor.*', 'profile.*', 'filament.*', 'nova.*',
    ];

    /**
     * Middleware (alias or class) whose routes are never listed while
     * routes.exclude_sensitive is on. "auth:sanctum" matches "auth".
     */
    public const SENSITIVE_MIDDLEWARE = [
        'auth', 'auth.basic', 'auth.session', 'can', 'signed', 'verified', 'password.confirm', 'guest',
        'admin', 'role', 'permission', 'role_or_permission',
        \Illuminate\Auth\Middleware\Authenticate::class,
        \Illuminate\Auth\Middleware\AuthenticateWithBasicAuth::class,
        \Illuminate\Auth\Middleware\Authorize::class,
        \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,
        \Illuminate\Auth\Middleware\RedirectIfAuthenticated::class,
        \Illuminate\Auth\Middleware\RequirePassword::class,
        \Illuminate\Routing\Middleware\ValidateSignature::class,
        \Illuminate\Session\Middleware\AuthenticateSession::class,
    ];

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
        $sensitive = (bool) ($this->config['exclude_sensitive'] ?? true);

        $uriPatterns = (array) ($this->config['exclude_uris'] ?? []);
        $namePatterns = (array) ($this->config['exclude_names'] ?? []);
        $blocked = array_map('strval', (array) ($this->config['exclude_middleware'] ?? []));

        if ($sensitive) {
            $uriPatterns = [...$uriPatterns, ...self::SENSITIVE_URIS];
            $namePatterns = [...$namePatterns, ...self::SENSITIVE_NAMES];
            $blocked = [...$blocked, ...self::SENSITIVE_MIDDLEWARE];
        }

        foreach ($uriPatterns as $pattern) {
            if (Str::is(ltrim((string) $pattern, '/') ?: '/', $uri)) {
                return true;
            }
        }

        $name = $route->getName();

        if ($name !== null) {
            foreach ($namePatterns as $pattern) {
                if (Str::is((string) $pattern, $name)) {
                    return true;
                }
            }
        }

        // ->withoutMiddleware('auth') makes a route public again.
        $removed = array_map($this->resolveAlias(...), $this->expandGroups($route->excludedMiddleware()));

        foreach ($this->expandGroups($route->gatherMiddleware()) as $middleware) {
            if (in_array($this->resolveAlias($middleware), $removed, true)) {
                continue;
            }

            $middleware = ltrim($middleware, '\\');

            if (in_array(Str::before($middleware, ':'), $blocked, true) || in_array($middleware, $blocked, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * "auth" and Authenticate::class are the same middleware. Parameters are
     * kept: removing "auth" does not remove "auth:web".
     */
    private function resolveAlias(string $middleware): string
    {
        [$name, $parameters] = array_pad(explode(':', $middleware, 2), 2, null);
        $class = $this->router->getMiddleware()[$name] ?? $name;

        return ltrim(is_string($class) ? $class : $name, '\\').($parameters === null ? '' : ':'.$parameters);
    }

    /**
     * Middleware names with groups replaced by their members, so a route in
     * a custom group that contains "auth" counts as behind "auth". The group
     * names stay in the list: they can be excluded too.
     *
     * @param  array<int, mixed>  $middleware
     * @param  array<string, true>  $seen
     * @return list<string>
     */
    private function expandGroups(array $middleware, array &$seen = []): array
    {
        $groups = $this->router->getMiddlewareGroups();
        $names = [];

        foreach ($middleware as $name) {
            if (! is_string($name) || isset($seen[$name])) {
                continue;
            }

            $seen[$name] = true;
            $names[] = $name;

            if (isset($groups[$name])) {
                array_push($names, ...$this->expandGroups((array) $groups[$name], $seen));
            }
        }

        return $names;
    }
}
