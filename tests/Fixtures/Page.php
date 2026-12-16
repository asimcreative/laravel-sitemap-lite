<?php

declare(strict_types=1);

namespace AsimCreative\SitemapLite\Tests\Fixtures;

use AsimCreative\SitemapLite\Contracts\Sitemapable;
use AsimCreative\SitemapLite\Url;
use Illuminate\Database\Eloquent\Model;

/**
 * Uses the posts table without a sitemapQuery(), and returns one URL per
 * language.
 */
class Page extends Model implements Sitemapable
{
    protected $table = 'posts';

    protected $guarded = [];

    /**
     * @return array<int, string>
     */
    public function toSitemapUrl(): array
    {
        return ['/en/'.$this->slug, '/ur/'.$this->slug];
    }
}
