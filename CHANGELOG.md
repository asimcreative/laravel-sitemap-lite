# Changelog

All notable changes to `asimcreative/laravel-sitemap-lite` are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/).

## Unreleased

### Fixed

- A route that removes a private middleware with `->withoutMiddleware()` (for example a public `/pricing` page inside an `auth` group) is now listed. It was left out, because the removed middleware was still counted.

## 1.0.2 - 2026-12-21

### Fixed

- Non-ASCII characters (for example an Urdu or accented slug), spaces and control characters in a URL are now percent-encoded in `<loc>`, as the sitemap protocol requires. Existing `%XX` escapes and the host name are left unchanged. Added `Url::encode()`.
- The homepage is listed once. `url('/')` and `route('home')` return `https://example.com`, while `/` in the `urls` config becomes `https://example.com/`, so a sitemap using both had two entries for the same page. An absolute URL without a path now gets its slash.

### Security

- Routes behind a custom middleware group that contains `auth` (or any other excluded middleware, also through a nested group) are no longer listed in the sitemap. Only the group's own name was checked, so `/downloads` behind `Route::middleware('members')` was listed even though the `members` group requires a login.

## 1.0.1 - 2026-12-16

### Security

- In the default `all` mode, admin, backend, dashboard, internal, API, login, register, password, account, profile and settings routes, and routes behind `auth`, `guest`, `can`, `signed`, `verified`, `admin`, `role` or `permission` middleware (by alias or class name), are no longer added to the sitemap by accident. This built-in list applies even with a config file published from 1.0.0. Turn it off with `routes.exclude_sensitive => false`; a route marked with `->sitemap()` is still always added.

### Changed

- README: documents the sensitive-route list and recommends `marked` mode as an explicit allow-list; install from GitHub through a Composer VCS repository (the package is not on Packagist yet); removed the Packagist badges.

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
