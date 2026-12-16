<?php

declare(strict_types=1);

namespace AsimCreative\SitemapLite\Tests\Feature;

use AsimCreative\SitemapLite\Tests\TestCase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

final class BuildCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('sitemap-lite.routes.enabled', false);
        config()->set('sitemap-lite.urls', ['/', '/about', '/contact']);
        Storage::fake('sitemaps');
    }

    public function test_it_writes_the_sitemap(): void
    {
        $this->artisan('sitemap:build')
            ->expectsOutputToContain('Sitemap built: 3 URLs in 1 file.')
            ->assertSuccessful();

        $this->assertSame(
            ['https://example.com/', 'https://example.com/about', 'https://example.com/contact'],
            $this->locs(Storage::disk('sitemaps')->get('sitemap.xml')),
        );
    }

    public function test_options_override_disk_path_and_limit(): void
    {
        Storage::fake('other');

        $this->artisan('sitemap:build', ['--disk' => 'other', '--path' => 'seo/sitemap.xml', '--max-urls' => 2])
            ->expectsOutputToContain('Sitemap built: 3 URLs in 3 files.')
            ->assertSuccessful();

        Storage::disk('other')->assertExists('seo/sitemap.xml');
        Storage::disk('other')->assertExists('seo/sitemap-1.xml');
        Storage::disk('other')->assertExists('seo/sitemap-2.xml');
        $this->assertSame(
            ['https://example.com/seo/sitemap-1.xml', 'https://example.com/seo/sitemap-2.xml'],
            $this->locs(Storage::disk('other')->get('seo/sitemap.xml')),
        );
    }

    public function test_invalid_limit_is_rejected(): void
    {
        $this->artisan('sitemap:build', ['--max-urls' => 'lots'])->assertFailed();
        $this->artisan('sitemap:build', ['--max-urls' => '60000'])->assertFailed();

        Storage::disk('sitemaps')->assertMissing('sitemap.xml');
    }

    public function test_build_errors_are_reported(): void
    {
        config()->set('sitemap-lite.urls', [['priority' => 0.5]]);

        $this->artisan('sitemap:build')
            ->expectsOutputToContain('Sitemap build failed: A sitemap URL array needs a "loc" string.')
            ->assertFailed();
    }

    public function test_it_clears_the_serving_cache(): void
    {
        Cache::forever('sitemap-lite', ['sitemap.xml' => 'old']);

        $this->artisan('sitemap:build')->assertSuccessful();

        $this->assertFalse(Cache::has('sitemap-lite'));
    }
}
