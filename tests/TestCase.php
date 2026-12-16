<?php

declare(strict_types=1);

namespace AsimCreative\SitemapLite\Tests;

use AsimCreative\SitemapLite\SitemapBuilder;
use AsimCreative\SitemapLite\SitemapLiteServiceProvider;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    /**
     * @param  Application  $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [SitemapLiteServiceProvider::class];
    }

    /**
     * @param  Application  $app
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.url', 'https://example.com');
        $app['config']->set('database.default', 'testing');
        $app['config']->set('cache.default', 'array');
        $app['config']->set('sitemap-lite.disk', 'sitemaps');
        $app['config']->set('filesystems.disks.sitemaps', ['driver' => 'local', 'root' => storage_path('framework/testing/disks/sitemaps')]);
    }

    protected function defineDatabaseMigrations(): void
    {
        Schema::create('posts', function (Blueprint $table): void {
            $table->id();
            $table->string('slug');
            $table->boolean('published')->default(true);
            $table->timestamps();
        });
    }

    protected function builder(): SitemapBuilder
    {
        return $this->app->make(SitemapBuilder::class);
    }

    /**
     * @return list<string>
     */
    protected function locs(string $xml): array
    {
        $document = simplexml_load_string($xml);
        $this->assertNotFalse($document, 'Invalid XML');

        $locs = [];

        foreach ($document->children() as $entry) {
            $locs[] = (string) $entry->loc;
        }

        return $locs;
    }
}
