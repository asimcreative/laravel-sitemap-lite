<?php

declare(strict_types=1);

namespace AsimCreative\SitemapLite;

/**
 * @internal
 */
final class Xml
{
    public const HEADER = '<?xml version="1.0" encoding="UTF-8"?>';

    public const NAMESPACE = 'http://www.sitemaps.org/schemas/sitemap/0.9';

    public static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
