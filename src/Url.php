<?php

declare(strict_types=1);

namespace AsimCreative\SitemapLite;

use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;

/**
 * One <url> entry.
 *
 *     Url::make('/blog/hello')
 *         ->lastModified($post->updated_at)
 *         ->changeFrequency('weekly')
 *         ->priority(0.8);
 */
final class Url
{
    private ?DateTimeInterface $lastModified = null;

    private ?ChangeFrequency $changeFrequency = null;

    private ?float $priority = null;

    public function __construct(private string $loc)
    {
        if (trim($loc) === '') {
            throw new InvalidArgumentException('A sitemap URL cannot be empty.');
        }
    }

    public static function make(string $loc): self
    {
        return new self($loc);
    }

    /**
     * Build from a string or an array with loc, lastmod, changefreq and
     * priority keys.
     *
     * @param  string|array{loc?: string, lastmod?: DateTimeInterface|string|null, changefreq?: ChangeFrequency|string|null, priority?: float|int|string|null}|self  $value
     */
    public static function from(string|array|self $value): self
    {
        if ($value instanceof self) {
            return $value;
        }

        if (is_string($value)) {
            return new self($value);
        }

        if (! isset($value['loc']) || ! is_string($value['loc'])) {
            throw new InvalidArgumentException('A sitemap URL array needs a "loc" string.');
        }

        return (new self($value['loc']))
            ->lastModified($value['lastmod'] ?? null)
            ->changeFrequency($value['changefreq'] ?? null)
            ->priority(isset($value['priority']) ? (float) $value['priority'] : null);
    }

    public function lastModified(DateTimeInterface|string|null $date): self
    {
        $this->lastModified = is_string($date) ? new DateTimeImmutable($date) : $date;

        return $this;
    }

    public function changeFrequency(ChangeFrequency|string|null $frequency): self
    {
        if (is_string($frequency)) {
            $frequency = ChangeFrequency::tryFrom(strtolower($frequency))
                ?? throw new InvalidArgumentException("Invalid changefreq [{$frequency}].");
        }

        $this->changeFrequency = $frequency;

        return $this;
    }

    public function priority(?float $priority): self
    {
        if ($priority !== null && ($priority < 0.0 || $priority > 1.0)) {
            throw new InvalidArgumentException("Priority must be between 0.0 and 1.0, [{$priority}] given.");
        }

        $this->priority = $priority;

        return $this;
    }

    /**
     * Fill in changefreq and priority when they are not set yet.
     */
    public function withDefaults(ChangeFrequency|string|null $frequency, ?float $priority): self
    {
        if ($this->changeFrequency === null && $frequency !== null) {
            $this->changeFrequency($frequency);
        }

        if ($this->priority === null && $priority !== null) {
            $this->priority($priority);
        }

        return $this;
    }

    /**
     * Turn a relative path into an absolute URL. The homepage always gets its
     * slash: url('/') gives "https://example.com", which is the same page as
     * "https://example.com/" and must not be listed twice.
     */
    public function resolve(string $baseUrl): self
    {
        if (! preg_match('#^https?://#i', $this->loc)) {
            $this->loc = rtrim($baseUrl, '/').'/'.ltrim($this->loc, '/');
        }

        $this->loc = preg_replace('#^(https?://[^/?\#]+)(?=[?\#]|$)#i', '$1/', $this->loc);

        return $this;
    }

    public function loc(): string
    {
        return $this->loc;
    }

    public function getLastModified(): ?DateTimeInterface
    {
        return $this->lastModified;
    }

    public function getChangeFrequency(): ?ChangeFrequency
    {
        return $this->changeFrequency;
    }

    public function getPriority(): ?float
    {
        return $this->priority;
    }

    /**
     * Percent-encode what the sitemap protocol does not allow unescaped in
     * a URL: non-ASCII characters (an Urdu or accented slug), spaces and
     * control characters. Existing %XX escapes are left alone, and so is the
     * host of an absolute URL (use its punycode form for a non-ASCII domain).
     */
    public static function encode(string $loc): string
    {
        $prefix = preg_match('#^[a-z][a-z0-9+.-]*://[^/?\#]*#i', $loc, $match) === 1 ? $match[0] : '';

        return $prefix.preg_replace_callback(
            '/[^\x21-\x7E]+/',
            static fn (array $chars): string => rawurlencode($chars[0]),
            substr($loc, strlen($prefix)),
        );
    }

    public function toXml(): string
    {
        $xml = '<url><loc>'.Xml::escape(self::encode($this->loc)).'</loc>';

        if ($this->lastModified !== null) {
            $xml .= '<lastmod>'.$this->lastModified->format(DateTimeInterface::ATOM).'</lastmod>';
        }

        if ($this->changeFrequency !== null) {
            $xml .= '<changefreq>'.$this->changeFrequency->value.'</changefreq>';
        }

        if ($this->priority !== null) {
            $xml .= '<priority>'.number_format($this->priority, 1, '.', '').'</priority>';
        }

        return $xml.'</url>';
    }
}
