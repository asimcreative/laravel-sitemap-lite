<?php

declare(strict_types=1);

namespace AsimCreative\SitemapLite;

use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use RuntimeException;

/**
 * Reads and writes sitemap files on a filesystem disk, or straight into the
 * public directory when no disk is configured.
 *
 * @internal
 */
final class SitemapStorage
{
    public function __construct(
        private readonly FilesystemFactory $filesystem,
        private readonly ?string $disk,
    ) {}

    public function put(string $path, string $contents): void
    {
        if ($this->disk !== null) {
            if (! $this->filesystem->disk($this->disk)->put($path, $contents)) {
                throw new RuntimeException("Could not write [{$path}] to the [{$this->disk}] disk.");
            }

            return;
        }

        $file = $this->publicPath($path);
        $directory = dirname($file);

        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            throw new RuntimeException("Could not create [{$directory}].");
        }

        if (file_put_contents($file, $contents, LOCK_EX) === false) {
            throw new RuntimeException("Could not write [{$file}].");
        }
    }

    public function exists(string $path): bool
    {
        return $this->disk !== null
            ? $this->filesystem->disk($this->disk)->exists($path)
            : is_file($this->publicPath($path));
    }

    public function get(string $path): ?string
    {
        if (! $this->exists($path)) {
            return null;
        }

        return $this->disk !== null
            ? $this->filesystem->disk($this->disk)->get($path)
            : (string) file_get_contents($this->publicPath($path));
    }

    public function delete(string $path): void
    {
        if ($this->disk !== null) {
            $this->filesystem->disk($this->disk)->delete($path);

            return;
        }

        if (is_file($file = $this->publicPath($path))) {
            unlink($file);
        }
    }

    private function publicPath(string $path): string
    {
        return public_path($path);
    }
}
