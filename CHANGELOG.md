# Changelog

All notable changes to `asimcreative/laravel-sitemap-lite` are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/).

## 1.0.0 - 2026-12-16

### Added

- `Url` value object with `lastmod`, `changefreq` (validated against the protocol values) and `priority` (0.0 to 1.0), plus XML escaping.
- `UrlSet` and `SitemapIndex` documents, both usable as HTTP responses.
- Route source: GET routes without required parameters, `all` or `marked` mode, URI/name/middleware exclusions and a `->sitemap()` route macro to set options or opt out.
- `Sitemapable` contract for Eloquent models, with an optional static `sitemapQuery()` and chunked loading.
- Custom URLs from config and `Sitemap::using()` callbacks.
- Site-wide `changefreq` and `priority` defaults and a configurable base URL.
- Automatic sitemap index with numbered parts above 50,000 URLs per file (configurable), and removal of stale parts.
- `sitemap:build` command writing to the public directory or any filesystem disk.
- Optional `/sitemap.xml` and `/sitemap-{n}.xml` routes serving the built file or a cached on-demand build.
- Support for Laravel 12 and 13 on PHP 8.2+.
