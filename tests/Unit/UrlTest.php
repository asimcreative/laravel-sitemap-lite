<?php

declare(strict_types=1);

namespace AsimCreative\SitemapLite\Tests\Unit;

use AsimCreative\SitemapLite\ChangeFrequency;
use AsimCreative\SitemapLite\Url;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class UrlTest extends TestCase
{
    public function test_it_renders_all_tags(): void
    {
        $url = Url::make('https://example.com/blog?a=1&b=2')
            ->lastModified(new DateTimeImmutable('2026-12-16 10:30:00+05:00'))
            ->changeFrequency(ChangeFrequency::Weekly)
            ->priority(0.8);

        $this->assertSame(
            '<url><loc>https://example.com/blog?a=1&amp;b=2</loc><lastmod>2026-12-16T10:30:00+05:00</lastmod><changefreq>weekly</changefreq><priority>0.8</priority></url>',
            $url->toXml(),
        );
    }

    public function test_non_ascii_characters_and_spaces_are_percent_encoded(): void
    {
        $this->assertSame(
            '<url><loc>https://example.com/blog/%D8%A7%D8%B1%D8%AF%D9%88-%D8%B3%D9%84%DA%AF?q=caf%C3%A9%20au%20lait&amp;p=1</loc></url>',
            Url::make('https://example.com/blog/اردو-سلگ?q=café au lait&p=1')->toXml(),
        );
    }

    public function test_existing_escapes_ascii_and_the_host_are_left_alone(): void
    {
        $this->assertSame('https://example.com/a%20b/c-d_e~f?x=%D8%A7#top', Url::encode('https://example.com/a%20b/c-d_e~f?x=%D8%A7#top'));
        $this->assertSame('/%C3%BCber', Url::encode('/über'));
        $this->assertSame('https://bücher.example/%C3%BC', Url::encode('https://bücher.example/ü'));
    }

    public function test_optional_tags_are_left_out(): void
    {
        $this->assertSame('<url><loc>https://example.com/</loc></url>', Url::make('https://example.com/')->toXml());
    }

    public function test_from_array_and_string(): void
    {
        $url = Url::from(['loc' => '/pricing', 'lastmod' => '2026-12-01', 'changefreq' => 'MONTHLY', 'priority' => '0.9']);

        $this->assertSame('/pricing', $url->loc());
        $this->assertSame('2026-12-01', $url->getLastModified()->format('Y-m-d'));
        $this->assertSame(ChangeFrequency::Monthly, $url->getChangeFrequency());
        $this->assertSame(0.9, $url->getPriority());

        $this->assertSame('/about', Url::from('/about')->loc());
        $this->assertSame($url, Url::from($url));
    }

    public function test_relative_paths_are_resolved_against_the_base_url(): void
    {
        $this->assertSame('https://example.com/about', Url::make('/about')->resolve('https://example.com/')->loc());
        $this->assertSame('https://example.com/', Url::make('/')->resolve('https://example.com')->loc());
        $this->assertSame('https://example.com/shop/item', Url::make('shop/item')->resolve('https://example.com')->loc());
        $this->assertSame('https://cdn.example.org/x', Url::make('https://cdn.example.org/x')->resolve('https://example.com')->loc());
    }

    public function test_a_homepage_without_a_path_gets_its_slash(): void
    {
        $this->assertSame('https://example.com/', Url::make('https://example.com')->resolve('https://example.com')->loc());
        $this->assertSame('http://localhost:8000/', Url::make('http://localhost:8000')->resolve('https://example.com')->loc());
        $this->assertSame('https://example.com/?lang=ur', Url::make('https://example.com?lang=ur')->resolve('https://example.com')->loc());
        $this->assertSame('https://example.com/about', Url::make('https://example.com/about')->resolve('https://example.com')->loc());
    }

    public function test_defaults_do_not_override_explicit_values(): void
    {
        $url = Url::make('/a')->priority(0.3)->withDefaults('daily', 0.5);

        $this->assertSame(0.3, $url->getPriority());
        $this->assertSame(ChangeFrequency::Daily, $url->getChangeFrequency());
    }

    public function test_priority_is_validated(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Url::make('/a')->priority(1.5);
    }

    public function test_changefreq_is_validated(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Url::make('/a')->changeFrequency('fortnightly');
    }

    public function test_empty_loc_and_array_without_loc_are_rejected(): void
    {
        try {
            Url::make('  ');
            $this->fail('Empty loc accepted');
        } catch (InvalidArgumentException) {
        }

        $this->expectException(InvalidArgumentException::class);

        Url::from(['priority' => 0.5]);
    }
}
