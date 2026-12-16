<?php

declare(strict_types=1);

namespace AsimCreative\SitemapLite\Tests\Feature;

use AsimCreative\SitemapLite\Tests\TestCase;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Routing\Router;

final class SensitiveRoutesTest extends TestCase
{
    /**
     * @param  Router  $router
     */
    protected function defineRoutes($router): void
    {
        $router->get('/', fn () => 'home');
        $router->get('/about', fn () => 'about');
        $router->get('/admin', fn () => 'admin');
        $router->get('/admin/users', fn () => 'users');
        $router->get('/backend/orders', fn () => 'orders');
        $router->get('/login', fn () => 'login')->name('login');
        $router->get('/sign-in', fn () => 'login')->middleware('guest');
        $router->get('/register', fn () => 'register');
        $router->get('/dashboard', fn () => 'dashboard');
        $router->get('/internal/metrics', fn () => 'metrics');
        $router->get('/api/v1/status', fn () => 'ok');
        $router->get('/account', fn () => 'account');
        $router->get('/reports', fn () => 'reports')->middleware(Authenticate::class);
        $router->get('/staff', fn () => 'staff')->middleware('admin');
        $router->get('/control', fn () => 'control')->name('admin.control');
        $router->get('/admin/help', fn () => 'help')->sitemap();
    }

    /**
     * Exclusions that come only from the published config file must not be
     * the only guard: an app that published the 1.0.0 config, or trimmed the
     * lists, still gets the built-in sensitive exclusions.
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('sitemap-lite.routes.exclude_uris', []);
        $app['config']->set('sitemap-lite.routes.exclude_names', []);
        $app['config']->set('sitemap-lite.routes.exclude_middleware', []);
    }

    /**
     * @return list<string>
     */
    private function routeLocs(): array
    {
        return array_map(fn ($url) => $url->loc(), $this->builder()->build()->all());
    }

    public function test_sensitive_routes_are_never_listed_by_default(): void
    {
        $this->assertEqualsCanonicalizing([
            'https://example.com/',
            'https://example.com/about',
            'https://example.com/admin/help',
        ], $this->routeLocs());
    }

    public function test_the_built_in_exclusions_can_be_turned_off(): void
    {
        config()->set('sitemap-lite.routes.exclude_sensitive', false);

        $locs = $this->routeLocs();

        $this->assertContains('https://example.com/admin', $locs);
        $this->assertContains('https://example.com/login', $locs);
        $this->assertContains('https://example.com/reports', $locs);
    }
}
