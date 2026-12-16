<?php

declare(strict_types=1);

namespace AsimCreative\SitemapLite\Tests\Feature;

use AsimCreative\SitemapLite\Tests\TestCase;

final class ServingDisabledTest extends TestCase
{
    public function test_no_route_is_registered_by_default(): void
    {
        $this->get('/sitemap.xml')->assertNotFound();
        $this->assertFalse($this->app['router']->has('sitemap-lite.index'));
    }
}
