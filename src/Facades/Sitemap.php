<?php

declare(strict_types=1);

namespace AsimCreative\SitemapLite\Facades;

use AsimCreative\SitemapLite\SitemapBuilder;
use Illuminate\Support\Facades\Facade;

/**
 * @method static SitemapBuilder using(\Closure $callback)
 * @method static SitemapBuilder forgetCallbacks()
 * @method static \AsimCreative\SitemapLite\UrlSet build()
 * @method static array<string, string> files(?string $path = null, ?int $maxUrls = null, ?\AsimCreative\SitemapLite\UrlSet $set = null)
 * @method static array<string, int> write(?string $disk = null, ?string $path = null, ?int $maxUrls = null, ?\AsimCreative\SitemapLite\UrlSet $set = null)
 * @method static string baseUrl()
 *
 * @see SitemapBuilder
 */
final class Sitemap extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return SitemapBuilder::class;
    }
}
