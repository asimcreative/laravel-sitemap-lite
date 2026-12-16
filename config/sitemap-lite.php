<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Base URL
    |--------------------------------------------------------------------------
    |
    | Relative paths ("/about") and sitemap index entries are made absolute
    | with this URL. null uses APP_URL.
    |
    */

    'base_url' => env('SITEMAP_BASE_URL'),

    /*
    |--------------------------------------------------------------------------
    | Output
    |--------------------------------------------------------------------------
    |
    | php artisan sitemap:build writes "path" into the public directory, or
    | onto a filesystem disk when "disk" is set. When there are more URLs
    | than max_urls_per_file, "path" becomes a sitemap index and the URLs go
    | into sitemap-1.xml, sitemap-2.xml... next to it. The protocol limit is
    | 50,000 URLs per file.
    |
    */

    'disk' => env('SITEMAP_DISK'),

    'path' => env('SITEMAP_PATH', 'sitemap.xml'),

    'max_urls_per_file' => 50000,

    /*
    |--------------------------------------------------------------------------
    | Defaults
    |--------------------------------------------------------------------------
    |
    | Used for entries that do not set their own. null leaves the tag out.
    | changefreq: always, hourly, daily, weekly, monthly, yearly, never.
    |
    */

    'defaults' => [
        'changefreq' => null,
        'priority' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Routes
    |--------------------------------------------------------------------------
    |
    | Adds named or unnamed GET routes that need no parameters.
    |
    | mode "all": every such route, minus the exclusions below and routes
    |             marked ->sitemap(false).
    | mode "marked": only routes marked with ->sitemap() or ->sitemap([...]).
    |              This is an explicit allow-list and the safest choice.
    |
    | exclude_sensitive: also skip a built-in list of private routes, even if
    | the lists below are edited: admin, backend, dashboard, internal, api,
    | login, register, password, account, profile and settings paths, the
    | matching route names, and routes behind auth, guest, can, signed,
    | verified, admin, role or permission middleware (alias or class). See
    | RouteCollector::SENSITIVE_* for the full lists. A route marked with
    | ->sitemap() is always added.
    |
    */

    'routes' => [
        'enabled' => true,

        'mode' => 'all',

        'exclude_sensitive' => true,

        // URI patterns (Str::is) that are never added.
        'exclude_uris' => [
            'api/*',
            'up',
            'sitemap*.xml',
            '_ignition/*',
            '_debugbar/*',
            'sanctum/*',
            'livewire/*',
            'telescope*',
            'horizon*',
            'pulse*',
            'storage/*',
        ],

        // Route name patterns (Str::is) that are never added.
        'exclude_names' => [
            'password.*',
            'verification.*',
            'logout',
        ],

        // Routes behind these middleware are never added ("auth:sanctum"
        // matches "auth").
        'exclude_middleware' => [
            'auth',
            'auth.basic',
            'auth.session',
            'can',
            'signed',
            'verified',
            'password.confirm',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Models
    |--------------------------------------------------------------------------
    |
    | Eloquent models that implement Sitemapable. They are read in chunks
    | with lazy(); add a static sitemapQuery() method to filter them, for
    | example to published posts only.
    |
    */

    'models' => [
        // App\Models\Post::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Custom URLs
    |--------------------------------------------------------------------------
    |
    | Strings or arrays with loc, lastmod, changefreq and priority.
    |
    */

    'urls' => [
        // '/',
        // ['loc' => '/pricing', 'changefreq' => 'monthly', 'priority' => 0.9],
    ],

    /*
    |--------------------------------------------------------------------------
    | Serving
    |--------------------------------------------------------------------------
    |
    | Register GET /sitemap.xml (and /sitemap-{n}.xml for split sitemaps).
    | A file written by sitemap:build is served when it exists; otherwise
    | the sitemap is built on the first request and cached for cache_ttl
    | seconds (null caches until sitemap:build --clear-cache).
    |
    */

    'serve' => [
        'enabled' => (bool) env('SITEMAP_SERVE', false),
        'middleware' => [],
        'cache_store' => env('SITEMAP_CACHE_STORE'),
        'cache_key' => 'sitemap-lite',
        'cache_ttl' => 3600,
    ],

];
