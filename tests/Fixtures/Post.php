<?php

declare(strict_types=1);

namespace AsimCreative\SitemapLite\Tests\Fixtures;

use AsimCreative\SitemapLite\Contracts\Sitemapable;
use AsimCreative\SitemapLite\Url;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Post extends Model implements Sitemapable
{
    protected $guarded = [];

    /**
     * @return Builder<self>
     */
    public static function sitemapQuery(): Builder
    {
        return static::query()->where('published', true);
    }

    public function toSitemapUrl(): Url
    {
        return Url::make('/blog/'.$this->slug)
            ->lastModified($this->updated_at)
            ->changeFrequency('weekly')
            ->priority(0.7);
    }
}
