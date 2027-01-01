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

    public function test_routes_in_a_middleware_group_that_contains_auth_are_not_listed(): void
    {
        $router = $this->app->make('router');
        $router->middlewareGroup('signed-in', ['auth:web']);
        $router->middlewareGroup('members', ['web', 'signed-in']);
        $router->middlewareGroup('marketing', ['web', 'throttle:60,1']);

        $router->get('/downloads', fn () => 'downloads')->middleware('members');
        $router->get('/downloads/faq', fn () => 'faq')->middleware('members')->sitemap();
        $router->get('/offers', fn () => 'offers')->middleware('marketing');

        $locs = $this->routeLocs();

        $this->assertNotContains('https://example.com/downloads', $locs);
        $this->assertContains('https://example.com/downloads/faq', $locs, 'Marked routes are always listed.');
        $this->assertContains('https://example.com/offers', $locs);
    }

    public function test_a_middleware_group_can_be_excluded_by_its_name(): void
    {
        $router = $this->app->make('router');
        $router->middlewareGroup('staging', ['web']);
        $router->get('/preview', fn () => 'preview')->middleware('staging');
        config()->set('sitemap-lite.routes.exclude_middleware', ['staging']);

        $this->assertNotContains('https://example.com/preview', $this->routeLocs());
    }

    public function test_middleware_removed_with_without_middleware_does_not_hide_a_route(): void
    {
        $router = $this->app->make('router');
        $router->aliasMiddleware('auth', Authenticate::class);
        $router->middlewareGroup('members', ['web', 'auth']);

        $router->middleware('members')->group(function (Router $router): void {
            $router->get('/plans', fn () => 'plans')->withoutMiddleware('auth');
            $router->get('/pricing', fn () => 'pricing')->withoutMiddleware(Authenticate::class);
            $router->get('/features', fn () => 'features')->withoutMiddleware('members');
            $router->get('/invoices', fn () => 'invoices');
            $router->get('/exports', fn () => 'exports')->middleware('verified')->withoutMiddleware('auth');
        });
        // Laravel keeps "auth:web" when only "auth" is removed.
        $router->get('/orders', fn () => 'orders')->middleware('auth:web')->withoutMiddleware('auth');

        $locs = $this->routeLocs();

        $this->assertContains('https://example.com/plans', $locs);
        $this->assertContains('https://example.com/pricing', $locs);
        $this->assertContains('https://example.com/features', $locs);
        $this->assertNotContains('https://example.com/invoices', $locs);
        $this->assertNotContains('https://example.com/exports', $locs);
        $this->assertNotContains('https://example.com/orders', $locs);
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
