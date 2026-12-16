<?php

declare(strict_types=1);

namespace AsimCreative\SitemapLite;

use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Config\Repository as Config;

/**
 * Caches the rendered files for the serving route.
 */
final class SitemapCache
{
    public function __construct(
        private readonly CacheFactory $cache,
        private readonly Config $config,
        private readonly SitemapBuilder $builder,
    ) {}

    /**
     * @return array<string, string> Rendered files keyed by path
     */
    public function files(): array
    {
        $ttl = $this->config->get('sitemap-lite.serve.cache_ttl', 3600);
        $build = fn (): array => $this->builder->files();

        return $ttl === null
            ? $this->store()->rememberForever($this->key(), $build)
            : $this->store()->remember($this->key(), (int) $ttl, $build);
    }

    public function forget(): void
    {
        $this->store()->forget($this->key());
    }

    private function store(): Repository
    {
        $store = $this->config->get('sitemap-lite.serve.cache_store');

        return $this->cache->store(is_string($store) && $store !== '' ? $store : null);
    }

    private function key(): string
    {
        return (string) $this->config->get('sitemap-lite.serve.cache_key', 'sitemap-lite');
    }
}
