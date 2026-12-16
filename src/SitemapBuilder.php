<?php

declare(strict_types=1);

namespace AsimCreative\SitemapLite;

use AsimCreative\SitemapLite\Contracts\Sitemapable;
use Closure;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Date;
use InvalidArgumentException;

/**
 * Builds the site's sitemap from routes, the custom URLs in config,
 * Sitemapable models and registered callbacks, in that order. A URL added
 * by a later source replaces the same URL from an earlier one.
 */
final class SitemapBuilder
{
    /** @var list<Closure(UrlSet): mixed> */
    private array $callbacks = [];

    public function __construct(
        private readonly Router $router,
        private readonly Config $config,
        private readonly FilesystemFactory $filesystem,
    ) {}

    /**
     * Add URLs from code, usually in a service provider's boot():
     *
     *     Sitemap::using(fn (UrlSet $set) => $set->add('/landing/eid-sale'));
     *
     * @param  Closure(UrlSet): mixed  $callback
     */
    public function using(Closure $callback): self
    {
        $this->callbacks[] = $callback;

        return $this;
    }

    public function forgetCallbacks(): self
    {
        $this->callbacks = [];

        return $this;
    }

    /**
     * Every URL of the site, absolute, with defaults applied.
     */
    public function build(): UrlSet
    {
        $set = new UrlSet;

        $set->add((new RouteCollector($this->router, (array) $this->option('routes', [])))->urls());
        $set->add((array) $this->option('urls', []));

        foreach ((array) $this->option('models', []) as $model) {
            $set->addSitemapables($this->records((string) $model));
        }

        foreach ($this->callbacks as $callback) {
            $callback($set);
        }

        $baseUrl = $this->baseUrl();
        $frequency = $this->option('defaults.changefreq');
        $priority = $this->option('defaults.priority');

        return $set->transform(static fn (Url $url): Url => $url
            ->resolve($baseUrl)
            ->withDefaults(is_string($frequency) ? $frequency : null, is_numeric($priority) ? (float) $priority : null));
    }

    /**
     * Rendered sitemap files keyed by their path: one urlset, or an index
     * plus numbered urlsets when there are more URLs than fit in one file.
     *
     * @return array<string, string>
     */
    public function files(?string $path = null, ?int $maxUrls = null, ?UrlSet $set = null): array
    {
        $path = $this->normalizePath($path ?? (string) $this->option('path', 'sitemap.xml'));
        $maxUrls = $maxUrls ?? (int) $this->option('max_urls_per_file', 50000);
        $set ??= $this->build();

        if ($maxUrls < 1 || $maxUrls > 50000) {
            throw new InvalidArgumentException('max_urls_per_file must be between 1 and 50000.');
        }

        if ($set->count() <= $maxUrls) {
            return [$path => $set->render()];
        }

        $index = new SitemapIndex;
        $files = [];
        $now = Date::now();

        foreach ($set->chunk($maxUrls) as $number => $chunk) {
            $chunkPath = self::chunkPath($path, $number + 1);
            $files[$chunkPath] = $chunk->render();
            $index->add($this->publicUrl($chunkPath), $now);
        }

        return [$path => $index->render()] + $files;
    }

    /**
     * Write the files to the configured disk (or the public directory)
     * and delete numbered files left over from a bigger earlier build.
     *
     * @return array<string, int> Written paths and their sizes in bytes
     */
    public function write(?string $disk = null, ?string $path = null, ?int $maxUrls = null, ?UrlSet $set = null): array
    {
        $disk ??= $this->option('disk');
        $path = $this->normalizePath($path ?? (string) $this->option('path', 'sitemap.xml'));
        $files = $this->files($path, $maxUrls, $set);
        $storage = new SitemapStorage($this->filesystem, is_string($disk) && $disk !== '' ? $disk : null);

        $written = [];

        foreach ($files as $file => $xml) {
            $storage->put($file, $xml);
            $written[$file] = strlen($xml);
        }

        // Remove sitemap-N.xml files that the new build no longer uses.
        for ($number = 1; ; $number++) {
            $chunk = self::chunkPath($path, $number);

            if (isset($files[$chunk])) {
                continue;
            }

            if (! $storage->exists($chunk)) {
                break;
            }

            $storage->delete($chunk);
        }

        return $written;
    }

    /**
     * "sitemap.xml" + 2 => "sitemap-2.xml"; keeps any folder.
     */
    public static function chunkPath(string $path, int $number): string
    {
        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $base = $extension === '' ? $path : substr($path, 0, -strlen($extension) - 1);

        return $base.'-'.$number.($extension === '' ? '' : '.'.$extension);
    }

    public function baseUrl(): string
    {
        $base = $this->option('base_url');

        if (! is_string($base) || $base === '') {
            $base = (string) $this->config->get('app.url', 'http://localhost');
        }

        return rtrim($base, '/');
    }

    /**
     * @return iterable<int, Sitemapable>
     */
    private function records(string $class): iterable
    {
        if (! is_a($class, Model::class, true) || ! is_a($class, Sitemapable::class, true)) {
            throw new InvalidArgumentException("[{$class}] must be an Eloquent model that implements ".Sitemapable::class.'.');
        }

        /** @var Builder<Model> $query */
        $query = method_exists($class, 'sitemapQuery') ? $class::sitemapQuery() : $class::query();

        /** @var iterable<int, Sitemapable> */
        return $query->lazy(1000);
    }

    private function publicUrl(string $path): string
    {
        return $this->baseUrl().'/'.ltrim($path, '/');
    }

    private function normalizePath(string $path): string
    {
        $path = trim(str_replace('\\', '/', $path), '/');

        return $path === '' ? 'sitemap.xml' : $path;
    }

    private function option(string $key, mixed $default = null): mixed
    {
        return $this->config->get("sitemap-lite.{$key}", $default);
    }
}
