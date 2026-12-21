<?php

declare(strict_types=1);

namespace AsimCreative\SitemapLite\Tests\Feature;

use AsimCreative\SitemapLite\Facades\Sitemap;
use AsimCreative\SitemapLite\SitemapBuilder;
use AsimCreative\SitemapLite\Tests\Fixtures\Page;
use AsimCreative\SitemapLite\Tests\Fixtures\Post;
use AsimCreative\SitemapLite\Tests\TestCase;
use AsimCreative\SitemapLite\Url;
use AsimCreative\SitemapLite\UrlSet;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

final class BuilderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('sitemap-lite.routes.enabled', false);
        Storage::fake('sitemaps');
        Carbon::setTestNow('2026-12-16 12:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Sitemap::forgetCallbacks();

        parent::tearDown();
    }

    public function test_models_config_urls_and_callbacks_are_combined(): void
    {
        Post::create(['slug' => 'hello-karachi', 'published' => true]);
        Post::create(['slug' => 'draft', 'published' => false]);

        config()->set('sitemap-lite.models', [Post::class]);
        config()->set('sitemap-lite.urls', ['/', ['loc' => '/pricing', 'priority' => 0.9]]);

        Sitemap::using(fn (UrlSet $set) => $set->add(Url::make('https://example.com/landing/eid-sale')->changeFrequency('daily')));

        $set = Sitemap::build();

        $this->assertSame([
            'https://example.com/',
            'https://example.com/pricing',
            'https://example.com/blog/hello-karachi',
            'https://example.com/landing/eid-sale',
        ], array_map(fn (Url $url) => $url->loc(), $set->all()));

        $post = $set->get('https://example.com/blog/hello-karachi');
        $this->assertSame(0.7, $post->getPriority());
        $this->assertSame('2026-12-16', $post->getLastModified()->format('Y-m-d'));
    }

    public function test_models_without_a_sitemap_query_and_with_several_urls(): void
    {
        Post::create(['slug' => 'faq', 'published' => false]);
        config()->set('sitemap-lite.models', [Page::class]);

        $locs = array_map(fn (Url $url) => $url->loc(), Sitemap::build()->all());

        $this->assertSame(['https://example.com/en/faq', 'https://example.com/ur/faq'], $locs);
    }

    public function test_the_homepage_is_listed_once(): void
    {
        config()->set('sitemap-lite.urls', ['/']);
        url()->forceRootUrl(config('app.url'));
        url()->forceScheme('https');
        Sitemap::using(fn (UrlSet $set) => $set->add(Url::make(url('/'))->priority(1.0)));

        $urls = array_values(Sitemap::build()->all());

        $this->assertCount(1, $urls);
        $this->assertSame('https://example.com/', $urls[0]->loc());
        $this->assertSame(1.0, $urls[0]->getPriority());
    }

    public function test_later_sources_override_earlier_ones(): void
    {
        config()->set('sitemap-lite.urls', [['loc' => '/about', 'priority' => 0.2]]);
        Sitemap::using(fn (UrlSet $set) => $set->add(Url::make('/about')->priority(0.8)));

        $set = Sitemap::build();

        $this->assertCount(1, $set);
        $this->assertSame(0.8, $set->get('https://example.com/about')->getPriority());
    }

    public function test_models_must_implement_sitemapable(): void
    {
        config()->set('sitemap-lite.models', [\stdClass::class]);

        $this->expectException(InvalidArgumentException::class);

        Sitemap::build();
    }

    public function test_a_small_sitemap_is_one_file(): void
    {
        config()->set('sitemap-lite.urls', ['/a', '/b']);

        $files = Sitemap::files();

        $this->assertSame(['sitemap.xml'], array_keys($files));
        $this->assertSame(['https://example.com/a', 'https://example.com/b'], $this->locs($files['sitemap.xml']));
    }

    public function test_large_sitemaps_are_split_into_an_index(): void
    {
        config()->set('sitemap-lite.urls', array_map(fn (int $i) => "/p/{$i}", range(1, 5)));

        $files = Sitemap::files(maxUrls: 2);

        $this->assertSame(['sitemap.xml', 'sitemap-1.xml', 'sitemap-2.xml', 'sitemap-3.xml'], array_keys($files));
        $this->assertStringContainsString('<sitemapindex', $files['sitemap.xml']);
        $this->assertSame([
            'https://example.com/sitemap-1.xml',
            'https://example.com/sitemap-2.xml',
            'https://example.com/sitemap-3.xml',
        ], $this->locs($files['sitemap.xml']));
        $this->assertStringContainsString('<lastmod>2026-12-16T12:00:00+00:00</lastmod>', $files['sitemap.xml']);
        $this->assertSame(['https://example.com/p/5'], $this->locs($files['sitemap-3.xml']));
    }

    public function test_the_default_limit_is_50000_urls_per_file(): void
    {
        $set = UrlSet::make();

        for ($i = 1; $i <= 50001; $i++) {
            $set->add("https://example.com/p/{$i}");
        }

        $files = Sitemap::files(set: $set);

        $this->assertSame(['sitemap.xml', 'sitemap-1.xml', 'sitemap-2.xml'], array_keys($files));
        $this->assertSame(50000, substr_count($files['sitemap-1.xml'], '<url>'));
        $this->assertSame(1, substr_count($files['sitemap-2.xml'], '<url>'));
    }

    public function test_limit_is_validated(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Sitemap::files(maxUrls: 50001, set: UrlSet::make());
    }

    public function test_chunk_paths_keep_folders_and_extensions(): void
    {
        $this->assertSame('sitemap-2.xml', SitemapBuilder::chunkPath('sitemap.xml', 2));
        $this->assertSame('seo/sitemap-1.xml', SitemapBuilder::chunkPath('seo/sitemap.xml', 1));
        $this->assertSame('sitemap-3', SitemapBuilder::chunkPath('sitemap', 3));
    }

    public function test_write_stores_files_and_removes_stale_parts(): void
    {
        config()->set('sitemap-lite.urls', array_map(fn (int $i) => "/p/{$i}", range(1, 5)));

        $written = Sitemap::write(maxUrls: 2);

        $this->assertSame(['sitemap.xml', 'sitemap-1.xml', 'sitemap-2.xml', 'sitemap-3.xml'], array_keys($written));
        Storage::disk('sitemaps')->assertExists('sitemap-3.xml');

        // Fewer URLs now: one file and no leftover parts.
        config()->set('sitemap-lite.urls', ['/only']);
        Storage::disk('sitemaps')->put('notes.txt', 'keep me');

        $this->assertSame(['sitemap.xml'], array_keys(Sitemap::write()));
        Storage::disk('sitemaps')->assertMissing('sitemap-1.xml');
        Storage::disk('sitemaps')->assertMissing('sitemap-3.xml');
        Storage::disk('sitemaps')->assertExists('notes.txt');
        $this->assertSame(['https://example.com/only'], $this->locs(Storage::disk('sitemaps')->get('sitemap.xml')));
    }

    public function test_without_a_disk_files_go_to_the_public_directory(): void
    {
        config()->set('sitemap-lite.disk', null);
        config()->set('sitemap-lite.urls', ['/']);

        $file = public_path('test-sitemaps/sitemap.xml');

        try {
            Sitemap::write(path: 'test-sitemaps/sitemap.xml');

            $this->assertFileExists($file);
            $this->assertSame(['https://example.com/'], $this->locs((string) file_get_contents($file)));
        } finally {
            @unlink($file);
            @rmdir(dirname($file));
        }
    }
}
