<?php

declare(strict_types=1);

namespace AsimCreative\SitemapLite;

use AsimCreative\SitemapLite\Contracts\Sitemapable;
use ArrayIterator;
use Countable;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\Response;
use IteratorAggregate;
use Traversable;

/**
 * A <urlset> document: one sitemap file.
 *
 * Adding a URL that is already in the set replaces the earlier entry and
 * keeps its position.
 *
 * @implements IteratorAggregate<int, Url>
 */
final class UrlSet implements Countable, IteratorAggregate, Responsable
{
    /** @var array<string, Url> */
    private array $urls = [];

    public static function make(): self
    {
        return new self;
    }

    /**
     * @param  Url|string|array<string, mixed>|iterable<int, Url|string|array<string, mixed>>  $url  One URL, a URL array with a "loc" key, or a list of them
     */
    public function add(Url|string|iterable $url): self
    {
        if ($url instanceof Url || is_string($url) || (is_array($url) && ! array_is_list($url))) {
            $url = Url::from($url);
            $this->urls[$url->loc()] = $url;

            return $this;
        }

        foreach ($url as $item) {
            $this->add($item);
        }

        return $this;
    }

    public function addSitemapable(Sitemapable $item): self
    {
        $url = $item->toSitemapUrl();

        if ($url !== null) {
            $this->add($url);
        }

        return $this;
    }

    /**
     * @param  iterable<int, Sitemapable>  $items
     */
    public function addSitemapables(iterable $items): self
    {
        foreach ($items as $item) {
            $this->addSitemapable($item);
        }

        return $this;
    }

    public function has(string $loc): bool
    {
        return isset($this->urls[$loc]);
    }

    public function get(string $loc): ?Url
    {
        return $this->urls[$loc] ?? null;
    }

    /**
     * Apply a callback to every URL, for example to resolve relative paths.
     *
     * @param  callable(Url): Url  $callback
     */
    public function transform(callable $callback): self
    {
        $urls = [];

        foreach ($this->urls as $url) {
            $url = $callback($url);
            $urls[$url->loc()] = $url;
        }

        $this->urls = $urls;

        return $this;
    }

    /**
     * @return list<Url>
     */
    public function all(): array
    {
        return array_values($this->urls);
    }

    /**
     * Split into sets of at most $size URLs.
     *
     * @return list<self>
     */
    public function chunk(int $size): array
    {
        $chunks = [];

        foreach (array_chunk($this->urls, max(1, $size), true) as $urls) {
            $set = new self;
            $set->urls = $urls;
            $chunks[] = $set;
        }

        return $chunks;
    }

    public function count(): int
    {
        return count($this->urls);
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->all());
    }

    public function render(): string
    {
        $xml = Xml::HEADER."\n".'<urlset xmlns="'.Xml::NAMESPACE.'">'."\n";

        foreach ($this->urls as $url) {
            $xml .= '  '.$url->toXml()."\n";
        }

        return $xml.'</urlset>'."\n";
    }

    public function toResponse($request): Response
    {
        return new Response($this->render(), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
