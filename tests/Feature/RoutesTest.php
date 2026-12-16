<?php

declare(strict_types=1);

namespace AsimCreative\SitemapLite\Tests\Feature;

use AsimCreative\SitemapLite\ChangeFrequency;
use AsimCreative\SitemapLite\Tests\TestCase;
use Illuminate\Routing\Router;

final class RoutesTest extends TestCase
{
    /**
     * @param  Router  $router
     */
    protected function defineRoutes($router): void
    {
        $router->get('/', fn () => 'home')->name('home');
        $router->view('/about', 'welcome');
        $router->get('/pricing', fn () => 'pricing')->sitemap(['priority' => 0.9, 'changefreq' => 'monthly', 'lastmod' => '2026-12-01']);
        $router->get('/contact', fn () => 'contact')->sitemap(0.6);
        $router->get('/blog/{page?}', fn () => 'blog');
        $router->get('/posts/{post}', fn () => 'post');
        $router->post('/newsletter', fn () => 'ok');
        $router->get('/dashboard', fn () => 'dashboard')->middleware('auth');
        $router->get('/billing', fn () => 'billing')->middleware('auth:sanctum');
        $router->get('/download', fn () => 'file')->middleware('signed');
        $router->get('/api/status', fn () => 'ok');
        $router->get('/up', fn () => 'ok');
        $router->get('/reset-password', fn () => 'reset')->name('password.request');
        $router->get('/thanks', fn () => 'thanks')->sitemap(false);
        $router->redirect('/old-about', '/about');
        $router->get('/members', fn () => 'members')->middleware('auth')->sitemap();
        $router->domain('shop.example.com')->get('/deals', fn () => 'deals');
        $router->domain('{tenant}.example.com')->get('/home', fn () => 'tenant');
        $router->fallback(fn () => 'missing');
    }

    public function test_all_mode_lists_public_parameterless_get_routes(): void
    {
        $locs = $this->builder()->build()->all();
        $locs = array_map(fn ($url) => $url->loc(), $locs);

        // Route order differs between Laravel versions (domain routes may come first).
        $this->assertEqualsCanonicalizing([
            'https://shop.example.com/deals',
            'https://example.com/',
            'https://example.com/about',
            'https://example.com/pricing',
            'https://example.com/contact',
            'https://example.com/blog',
            'https://example.com/members',
        ], $locs);
    }

    public function test_route_options_set_tags(): void
    {
        $set = $this->builder()->build();

        $pricing = $set->get('https://example.com/pricing');
        $this->assertSame(0.9, $pricing->getPriority());
        $this->assertSame(ChangeFrequency::Monthly, $pricing->getChangeFrequency());
        $this->assertSame('2026-12-01', $pricing->getLastModified()->format('Y-m-d'));

        $this->assertSame(0.6, $set->get('https://example.com/contact')->getPriority());
        $this->assertNull($set->get('https://example.com/about')->getPriority());
    }

    public function test_marked_mode_only_lists_marked_routes(): void
    {
        config()->set('sitemap-lite.routes.mode', 'marked');

        $locs = array_map(fn ($url) => $url->loc(), $this->builder()->build()->all());

        $this->assertSame([
            'https://example.com/pricing',
            'https://example.com/contact',
            'https://example.com/members',
        ], $locs);
    }

    public function test_routes_can_be_turned_off_and_exclusions_configured(): void
    {
        config()->set('sitemap-lite.routes.exclude_uris', ['blog', 'about']);
        config()->set('sitemap-lite.routes.exclude_names', ['home']);

        $locs = array_map(fn ($url) => $url->loc(), $this->builder()->build()->all());

        $this->assertNotContains('https://example.com/blog', $locs);
        $this->assertNotContains('https://example.com/about', $locs);
        $this->assertNotContains('https://example.com/', $locs);
        $this->assertContains('https://example.com/up', $locs);

        config()->set('sitemap-lite.routes.enabled', false);

        $this->assertCount(0, $this->builder()->build());
    }

    public function test_defaults_and_base_url_apply_to_routes(): void
    {
        config()->set('sitemap-lite.base_url', 'https://www.example.pk/');
        config()->set('sitemap-lite.defaults', ['changefreq' => 'daily', 'priority' => 0.5]);

        $set = $this->builder()->build();

        $about = $set->get('https://www.example.pk/about');
        $this->assertNotNull($about);
        $this->assertSame(ChangeFrequency::Daily, $about->getChangeFrequency());
        $this->assertSame(0.5, $about->getPriority());
        $this->assertSame(0.9, $set->get('https://www.example.pk/pricing')->getPriority());
    }
}
