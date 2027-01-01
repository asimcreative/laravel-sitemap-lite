# Laravel Sitemap Lite: XML sitemap generator for Laravel routes and Eloquent models

Laravel Sitemap Lite is a free, open-source XML sitemap builder for Laravel 12 and 13 that creates `sitemap.xml` from your routes, your Eloquent models and any custom URLs, with `lastmod`, `changefreq` and `priority`, and splits large sites into a sitemap index at 50,000 URLs per file. It is built by [Muhammad Asim Saleem](https://www.asimsaleem.dev).

[![CI](https://github.com/asimcreative/laravel-sitemap-lite/actions/workflows/ci.yml/badge.svg)](https://github.com/asimcreative/laravel-sitemap-lite/actions/workflows/ci.yml) [![Latest Version](https://img.shields.io/packagist/v/asimcreative/laravel-sitemap-lite.svg)](https://packagist.org/packages/asimcreative/laravel-sitemap-lite) [![Total Downloads](https://img.shields.io/packagist/dt/asimcreative/laravel-sitemap-lite.svg)](https://packagist.org/packages/asimcreative/laravel-sitemap-lite) [![PHP Version](https://img.shields.io/badge/php-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)](https://www.php.net) [![Laravel](https://img.shields.io/badge/laravel-12.x%20%7C%2013.x-FF2D20?style=flat-square&logo=laravel&logoColor=white)](https://laravel.com) [![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg?style=flat-square)](LICENSE)

```bash
composer require asimcreative/laravel-sitemap-lite
```

Build it with `php artisan sitemap:build` or serve it from a cached route. No crawler, no headless browser, no extra dependencies.

```php
class Post extends Model implements Sitemapable
{
    public function toSitemapUrl(): Url
    {
        return Url::make(route('posts.show', $this))->lastModified($this->updated_at)->priority(0.7);
    }
}
```

```bash
php artisan sitemap:build
# sitemap.xml ........................................ 18.2 KB
# Sitemap built: 214 URLs in 1 file.
```

## Features

- **Routes**: every public GET route without required parameters, or only the ones you mark with `->sitemap()`
- **Models**: any Eloquent model that implements `Sitemapable`, read in chunks with `lazy()` so memory stays flat
- **Custom URLs** from the config file or from code (`Sitemap::using(...)`)
- `lastmod`, `changefreq` and `priority` per URL, with site-wide defaults
- Automatic **sitemap index** with `sitemap-1.xml`, `sitemap-2.xml`... when there are more than 50,000 URLs (configurable)
- `php artisan sitemap:build` writes to the `public` directory or any filesystem disk and removes leftover parts from earlier, bigger builds
- Optional `GET /sitemap.xml` route that serves the built file, or builds on demand and caches it
- Safe route defaults: admin, dashboard, login, account and API paths, and routes behind `auth`, `guest`, `can`, `signed` or `verified`, are never listed unless you mark them; also `up`, Telescope, Horizon, Livewire and more
- Valid, escaped XML; relative paths are made absolute with `APP_URL`, and non-ASCII characters (such as an Urdu slug) and spaces in a URL are percent-encoded
- Laravel 12 and 13, PHP 8.2+

## Installation

```bash
composer require asimcreative/laravel-sitemap-lite
```

Publish the config file:

```bash
php artisan vendor:publish --tag=sitemap-lite-config
```

Build the sitemap and tell search engines where it is, in `public/robots.txt`:

```bash
php artisan sitemap:build
```

```
Sitemap: https://example.com/sitemap.xml
```

Rebuild it on a schedule in `routes/console.php`:

```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('sitemap:build')->daily();
```

## Sources

URLs are collected in this order: routes, config `urls`, models, then `Sitemap::using()` callbacks. When the same URL comes from two sources, the later one wins and the URL keeps its first position.

### Routes

By default (`'mode' => 'all'`) every route that

- answers GET,
- has no required parameters (optional ones are dropped: `/blog/{page?}` becomes `/blog`),
- is not a redirect or the fallback route,
- does not match `exclude_uris`, `exclude_names` or `exclude_middleware`,
- is not a private route from the built-in sensitive list (below)

is added. Set details or opt out per route with the `sitemap()` macro:

```php
Route::view('/', 'home')->sitemap(['priority' => 1.0, 'changefreq' => 'daily']);
Route::view('/pricing', 'pricing')->sitemap(0.9);                  // priority only
Route::view('/delivery-cities', 'cities')->sitemap(['lastmod' => '2026-12-01']);
Route::view('/thank-you', 'thanks')->sitemap(false);               // never listed
```

With `'mode' => 'marked'` only routes with `->sitemap()` are added. A marked route is always added, even behind excluded middleware. Marked mode is an explicit allow-list, so it is the safest choice if your app has many private pages.

#### Private routes are never listed by accident

With `'exclude_sensitive' => true` (the default) these are skipped in `all` mode, on top of your own exclusion lists and even if you published an older config file without them:

- URIs: `admin`, `administrator`, `backend`, `cp`, `panel`, `nova`, `filament`, `dashboard`, `internal`, `private`, `api`, `auth`, `oauth` (each with everything under it), `login`, `logout`, `register`, `signup`, `signin`, `forgot-password`, `reset-password`, `password/*`, `verify-email`, `email/*`, `two-factor*`, `user/*`, `account`, `profile` and `settings` (with everything under them)
- Route names: `admin`, `admin.*`, `dashboard`, `dashboard.*`, `login`, `logout`, `register`, `password.*`, `verification.*`, `two-factor.*`, `profile.*`, `filament.*`, `nova.*`
- Middleware, by alias or class: `auth` (any guard), `auth.basic`, `auth.session`, `guest`, `can`, `signed`, `verified`, `password.confirm`, `admin`, `role`, `permission`, `role_or_permission`. A route behind a middleware group that contains one of these is skipped too. Middleware that a route removes with `->withoutMiddleware()` does not count

To list one of these on purpose, mark the route with `->sitemap()`. Set `'exclude_sensitive' => false` only if you want to rely on your own lists alone. Private pages behind a custom middleware alias that is not listed here still need to go into `exclude_middleware`, so check the output once with `php artisan sitemap:build` before you submit it.

### Models

```php
use AsimCreative\SitemapLite\Contracts\Sitemapable;
use AsimCreative\SitemapLite\Url;
use Illuminate\Database\Eloquent\Builder;

class Product extends Model implements Sitemapable
{
    // Optional: which records to include. Without it, all records are used.
    public static function sitemapQuery(): Builder
    {
        return static::query()->where('is_active', true);
    }

    public function toSitemapUrl(): Url|string|array|null
    {
        return Url::make(route('products.show', $this->slug))
            ->lastModified($this->updated_at)
            ->changeFrequency('weekly')
            ->priority(0.8);
    }
}
```

Register the model in `config/sitemap-lite.php`:

```php
'models' => [
    App\Models\Product::class,
    App\Models\Post::class,
],
```

`toSitemapUrl()` can return a `Url`, a plain string, a list of them (for example one URL per language: `['/en/about', '/ur/about']`), or `null` to skip the record.

### Custom URLs

In config:

```php
'urls' => [
    '/',
    '/cash-on-delivery',
    ['loc' => '/pricing', 'changefreq' => 'monthly', 'priority' => 0.9],
    ['loc' => 'https://shop.example.com/', 'lastmod' => '2026-12-16'],
],
```

From code, in a service provider's `boot()`:

```php
use AsimCreative\SitemapLite\Facades\Sitemap;
use AsimCreative\SitemapLite\Url;
use AsimCreative\SitemapLite\UrlSet;

Sitemap::using(function (UrlSet $set) {
    foreach (City::pluck('slug') as $city) {
        $set->add(Url::make("/delivery/{$city}")->changeFrequency('monthly'));
    }
});
```

## Configuration

```php
return [
    'base_url' => env('SITEMAP_BASE_URL'),            // null = APP_URL
    'disk' => env('SITEMAP_DISK'),                    // null = public directory
    'path' => env('SITEMAP_PATH', 'sitemap.xml'),
    'max_urls_per_file' => 50000,

    'defaults' => ['changefreq' => null, 'priority' => null],

    'routes' => [
        'enabled' => true,
        'mode' => 'all',                              // all | marked
        'exclude_sensitive' => true,                  // built-in private routes, see above
        'exclude_uris' => ['api/*', 'up', 'sitemap*.xml', '_ignition/*', '_debugbar/*', 'sanctum/*',
                           'livewire/*', 'telescope*', 'horizon*', 'pulse*', 'storage/*'],
        'exclude_names' => ['password.*', 'verification.*', 'logout'],
        'exclude_middleware' => ['auth', 'auth.basic', 'auth.session', 'can', 'signed', 'verified', 'password.confirm'],
    ],

    'models' => [],
    'urls' => [],

    'serve' => [
        'enabled' => (bool) env('SITEMAP_SERVE', false),
        'middleware' => [],
        'cache_store' => env('SITEMAP_CACHE_STORE'),
        'cache_key' => 'sitemap-lite',
        'cache_ttl' => 3600,                          // seconds; null = until the next sitemap:build
    ],
];
```

## Building

```bash
php artisan sitemap:build
php artisan sitemap:build --disk=s3 --path=sitemaps/sitemap.xml
php artisan sitemap:build --max-urls=10000
```

When there are more URLs than `max_urls_per_file`, the files look like this:

```
sitemap.xml       <sitemapindex> pointing at the parts
sitemap-1.xml     URLs 1 - 50,000
sitemap-2.xml     URLs 50,001 - ...
```

Index entries use `base_url` plus the file path, so with the default public directory they are `https://example.com/sitemap-1.xml`. Part files left over from an earlier, bigger build are deleted.

## Serving from a route

If you would rather not write files (read-only filesystems, several servers behind a load balancer), turn on the route:

```dotenv
SITEMAP_SERVE=true
```

`GET /sitemap.xml` and `GET /sitemap-{n}.xml` then:

1. return the file written by `sitemap:build` on the configured disk, if there is one;
2. otherwise build the sitemap, cache the rendered files for `cache_ttl` seconds and return them.

`sitemap:build` clears that cache. The responses are `application/xml` with `X-Robots-Tag: noindex`. With the default public directory the web server usually serves an existing `public/sitemap.xml` directly, before Laravel sees the request.

## Using the building blocks

```php
use AsimCreative\SitemapLite\SitemapIndex;
use AsimCreative\SitemapLite\Url;
use AsimCreative\SitemapLite\UrlSet;

// A one-off sitemap in a controller (UrlSet is Responsable)
return UrlSet::make()
    ->add('https://example.com/')
    ->add(Url::make('https://example.com/news')->changeFrequency('hourly'))
    ->addSitemapables(Post::latest()->take(1000)->get());

// Your own index
return SitemapIndex::make()->add('https://example.com/sitemap-products.xml', now());

// The full site sitemap without writing anything
$set = Sitemap::build();     // UrlSet
$files = Sitemap::files();   // ['sitemap.xml' => '<?xml ...']
```

## FAQ

### Is Laravel Sitemap Lite free?

Yes. It is open source under the MIT License and installs from Packagist with `composer require asimcreative/laravel-sitemap-lite`.

### Which Laravel and PHP versions are supported?

Laravel 12 and 13 on PHP 8.2 or newer. CI runs the tests on PHP 8.2, 8.3 and 8.4 with Laravel 12, on PHP 8.3 and 8.4 with Laravel 13, and once with the lowest allowed dependency versions.

### How is this different from spatie/laravel-sitemap?

Spatie's package can crawl your site to find pages and supports extra tags such as images and alternate languages. This package does not crawl: it builds the sitemap from your routes, `Sitemapable` models and custom URLs, sticks to the core sitemap protocol and has no extra dependencies.

### Does it crawl my site?

No. It reads your route list, your models and the URLs you give it. That makes it fast and predictable, and it works before the site is live.

### What about the 50 MB size limit?

The protocol allows 50,000 URLs and 50 MB (uncompressed) per file. At 50,000 URLs a file is usually 5-10 MB, well under the limit. If your URLs are unusually long, lower `max_urls_per_file`.

### Does Google use `changefreq` and `priority`?

Google says it ignores both and uses `lastmod` when it is accurate. Other search engines may still read them, so they are supported but optional. Set a real `lastmod` (such as `updated_at`) where you can.

### My routes are cached. Does that matter?

`sitemap:build` works with cached routes, including the `->sitemap()` options. The serving route is registered by the package's service provider, so run `php artisan route:cache` after turning `SITEMAP_SERVE` on.

### Can I add image or hreflang tags?

Not in this lite package. It sticks to the core sitemap protocol. For hreflang, return one URL per language from `toSitemapUrl()`.

## Testing

```bash
composer install
composer test
```

The suite covers URL rendering and validation, route collection and exclusions (including the built-in sensitive routes), models, custom URLs, index splitting at 50,000 URLs, writing and cleaning files, the artisan command and the cached serving route.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

The MIT License (MIT). See [LICENSE](LICENSE).

Built by [Asim Saleem](https://www.asimsaleem.dev).
