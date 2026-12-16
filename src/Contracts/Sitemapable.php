<?php

declare(strict_types=1);

namespace AsimCreative\SitemapLite\Contracts;

use AsimCreative\SitemapLite\Url;

/**
 * Implement on an Eloquent model (or any object) to put it in the sitemap.
 *
 *     public function toSitemapUrl(): Url
 *     {
 *         return Url::make(route('posts.show', $this))
 *             ->lastModified($this->updated_at)
 *             ->priority(0.7);
 *     }
 *
 * Return a string for a plain URL, a list for several URLs (for example
 * one per language), or null to leave this record out.
 */
interface Sitemapable
{
    /**
     * @return Url|string|array<int, Url|string>|null
     */
    public function toSitemapUrl(): Url|string|array|null;
}
