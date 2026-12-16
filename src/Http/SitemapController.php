<?php

declare(strict_types=1);

namespace AsimCreative\SitemapLite\Http;

use AsimCreative\SitemapLite\SitemapCache;
use AsimCreative\SitemapLite\SitemapStorage;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Serves sitemap.xml and its numbered parts: the files written by
 * sitemap:build when they exist, otherwise a cached on-demand build.
 */
final class SitemapController
{
    public function __invoke(Request $request, Config $config, FilesystemFactory $filesystem, SitemapCache $cache): Response
    {
        $path = ltrim($request->path(), '/');

        $disk = $config->get('sitemap-lite.disk');
        $storage = new SitemapStorage($filesystem, is_string($disk) && $disk !== '' ? $disk : null);

        $xml = $storage->get($path) ?? ($cache->files()[$path] ?? null);

        abort_if($xml === null, 404);

        return new Response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
