<?php

declare(strict_types=1);

namespace AsimCreative\SitemapLite;

use Countable;
use DateTimeInterface;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\Response;

/**
 * A <sitemapindex> document that points at sitemap files.
 */
final class SitemapIndex implements Countable, Responsable
{
    /** @var array<string, DateTimeInterface|null> */
    private array $sitemaps = [];

    public static function make(): self
    {
        return new self;
    }

    public function add(string $loc, ?DateTimeInterface $lastModified = null): self
    {
        $this->sitemaps[$loc] = $lastModified;

        return $this;
    }

    /**
     * @return array<string, DateTimeInterface|null>
     */
    public function all(): array
    {
        return $this->sitemaps;
    }

    public function count(): int
    {
        return count($this->sitemaps);
    }

    public function render(): string
    {
        $xml = Xml::HEADER."\n".'<sitemapindex xmlns="'.Xml::NAMESPACE.'">'."\n";

        foreach ($this->sitemaps as $loc => $lastModified) {
            $xml .= '  <sitemap><loc>'.Xml::escape($loc).'</loc>';

            if ($lastModified !== null) {
                $xml .= '<lastmod>'.$lastModified->format(DateTimeInterface::ATOM).'</lastmod>';
            }

            $xml .= '</sitemap>'."\n";
        }

        return $xml.'</sitemapindex>'."\n";
    }

    public function toResponse($request): Response
    {
        return new Response($this->render(), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
