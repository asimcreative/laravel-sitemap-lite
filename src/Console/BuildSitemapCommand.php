<?php

declare(strict_types=1);

namespace AsimCreative\SitemapLite\Console;

use AsimCreative\SitemapLite\SitemapBuilder;
use AsimCreative\SitemapLite\SitemapCache;
use Illuminate\Console\Command;
use Throwable;

final class BuildSitemapCommand extends Command
{
    protected $signature = 'sitemap:build
        {--disk= : Filesystem disk to write to (default: the public directory)}
        {--path= : File path of the sitemap (default: sitemap.xml)}
        {--max-urls= : URLs per file before splitting into a sitemap index (max 50000)}';

    protected $description = 'Build sitemap.xml from routes, models and custom URLs';

    public function handle(SitemapBuilder $builder, SitemapCache $cache): int
    {
        $maxUrls = $this->option('max-urls');

        if ($maxUrls !== null && (! ctype_digit((string) $maxUrls) || (int) $maxUrls < 1 || (int) $maxUrls > 50000)) {
            $this->components->error('--max-urls must be a whole number between 1 and 50000.');

            return self::INVALID;
        }

        try {
            $set = $builder->build();
            $written = $builder->write(
                $this->stringOption('disk'),
                $this->stringOption('path'),
                $maxUrls === null ? null : (int) $maxUrls,
                $set,
            );
        } catch (Throwable $e) {
            $this->components->error('Sitemap build failed: '.$e->getMessage());

            return self::FAILURE;
        }

        $cache->forget();

        foreach ($written as $path => $bytes) {
            $this->components->twoColumnDetail($path, number_format($bytes / 1024, 1).' KB');
        }

        $this->components->info(sprintf(
            'Sitemap built: %s URLs in %d %s.',
            number_format($set->count()),
            count($written),
            count($written) === 1 ? 'file' : 'files',
        ));

        return self::SUCCESS;
    }

    private function stringOption(string $name): ?string
    {
        $value = $this->option($name);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
