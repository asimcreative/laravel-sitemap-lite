<?php

declare(strict_types=1);

namespace AsimCreative\SitemapLite\Tests\Feature;

use AsimCreative\SitemapLite\Tests\TestCase;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

final class ServingTest extends TestCase
{
    /**
     * @param  Application  $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('sitemap-lite.serve.enabled', true);
        $app['config']->set('sitemap-lite.urls', ['/', '/about']);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('sitemaps');
    }

    public function test_it_builds_and_caches_on_demand(): void
    {
        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $this->assertStringStartsWith('application/xml', (string) $response->headers->get('Content-Type'));
        $this->assertSame('noindex', $response->headers->get('X-Robots-Tag'));
        $this->assertSame(['https://example.com/', 'https://example.com/about'], $this->locs($response->getContent()));
        $this->assertTrue(Cache::has('sitemap-lite'));

        // Served from the cache: config changes are not picked up until it expires.
        config()->set('sitemap-lite.urls', ['/changed']);
        $this->assertSame(['https://example.com/', 'https://example.com/about'], $this->locs($this->get('/sitemap.xml')->getContent()));
    }

    public function test_the_routes_themselves_are_not_in_the_sitemap(): void
    {
        $locs = $this->locs($this->get('/sitemap.xml')->getContent());

        $this->assertNotContains('https://example.com/sitemap.xml', $locs);
    }

    public function test_a_built_file_wins_over_the_cache(): void
    {
        $this->artisan('sitemap:build')->assertSuccessful();
        Storage::disk('sitemaps')->put('sitemap.xml', '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>https://example.com/from-file</loc></url></urlset>');

        $this->assertSame(['https://example.com/from-file'], $this->locs($this->get('/sitemap.xml')->getContent()));
    }

    public function test_numbered_parts_are_served_and_unknown_parts_404(): void
    {
        config()->set('sitemap-lite.max_urls_per_file', 1);

        $index = $this->locs($this->get('/sitemap.xml')->getContent());
        $this->assertSame(['https://example.com/sitemap-1.xml', 'https://example.com/sitemap-2.xml'], $index);

        $this->assertSame(['https://example.com/about'], $this->locs($this->get('/sitemap-2.xml')->getContent()));
        $this->get('/sitemap-3.xml')->assertNotFound();
        $this->get('/sitemap-0.xml')->assertNotFound();
    }

    public function test_cache_ttl_null_caches_forever(): void
    {
        config()->set('sitemap-lite.serve.cache_ttl', null);

        $this->get('/sitemap.xml')->assertOk();

        $this->assertTrue(Cache::has('sitemap-lite'));
    }
}
