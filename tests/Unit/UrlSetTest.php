<?php

declare(strict_types=1);

namespace AsimCreative\SitemapLite\Tests\Unit;

use AsimCreative\SitemapLite\Contracts\Sitemapable;
use AsimCreative\SitemapLite\SitemapIndex;
use AsimCreative\SitemapLite\Url;
use AsimCreative\SitemapLite\UrlSet;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class UrlSetTest extends TestCase
{
    public function test_it_renders_a_valid_urlset(): void
    {
        $xml = UrlSet::make()->add('https://example.com/')->add(Url::make('https://example.com/a')->priority(1.0))->render();

        $this->assertSame(
            '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n"
            .'  <url><loc>https://example.com/</loc></url>'."\n"
            .'  <url><loc>https://example.com/a</loc><priority>1.0</priority></url>'."\n"
            .'</urlset>'."\n",
            $xml,
        );

        $this->assertNotFalse(simplexml_load_string($xml));
    }

    public function test_it_accepts_lists_arrays_and_sitemapables(): void
    {
        $item = new class implements Sitemapable
        {
            public function toSitemapUrl(): Url|string|array|null
            {
                return ['/ur/about', '/en/about'];
            }
        };

        $skipped = new class implements Sitemapable
        {
            public function toSitemapUrl(): Url|string|array|null
            {
                return null;
            }
        };

        $set = UrlSet::make()
            ->add(['/a', ['loc' => '/b', 'priority' => 0.5]])
            ->addSitemapables([$item, $skipped]);

        $this->assertSame(['/a', '/b', '/ur/about', '/en/about'], array_map(fn (Url $u) => $u->loc(), $set->all()));
        $this->assertSame(0.5, $set->get('/b')->getPriority());
    }

    public function test_duplicates_replace_the_earlier_entry_in_place(): void
    {
        $set = UrlSet::make()->add('/a')->add('/b')->add(Url::make('/a')->priority(0.9));

        $this->assertCount(2, $set);
        $this->assertSame(['/a', '/b'], array_map(fn (Url $u) => $u->loc(), $set->all()));
        $this->assertSame(0.9, $set->get('/a')->getPriority());
        $this->assertTrue($set->has('/b'));
    }

    public function test_chunking(): void
    {
        $set = UrlSet::make();

        foreach (range(1, 5) as $i) {
            $set->add("/p{$i}");
        }

        $chunks = $set->chunk(2);

        $this->assertCount(3, $chunks);
        $this->assertSame([2, 2, 1], array_map('count', $chunks));
        $this->assertSame('/p5', $chunks[2]->all()[0]->loc());
    }

    public function test_sitemap_index(): void
    {
        $index = SitemapIndex::make()
            ->add('https://example.com/sitemap-1.xml', new DateTimeImmutable('2026-12-16T00:00:00+00:00'))
            ->add('https://example.com/sitemap-2.xml');

        $xml = $index->render();

        $this->assertCount(2, $index);
        $this->assertStringContainsString('<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', $xml);
        $this->assertStringContainsString('<sitemap><loc>https://example.com/sitemap-1.xml</loc><lastmod>2026-12-16T00:00:00+00:00</lastmod></sitemap>', $xml);
        $this->assertStringContainsString('<sitemap><loc>https://example.com/sitemap-2.xml</loc></sitemap>', $xml);
        $this->assertNotFalse(simplexml_load_string($xml));
    }
}
