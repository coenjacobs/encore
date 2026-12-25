<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Distribution;

/**
 * @internal
 * @SuppressWarnings("PHPMD.StaticAccess")
 */
abstract class IndexedDistribution implements Distribution
{
    protected const MAX_MIB = 16;
    protected const MAX_BYTES = self::MAX_MIB * 1024 * 1024;

    /** @var array<string|int, string> Normalised paths mapped to original file names. */
    private array $files = [];

    protected function add(string $path, string $file): void
    {
        $key = Path::normalize($path);
        if ($key === null || $key === '') {
            throw new DistributionException("Invalid distribution entry: $path");
        }
        if (isset($this->files[$key])) {
            throw new DistributionException("Duplicate distribution entry: $key");
        }

        $this->files[$key] = $file;
    }

    public function paths(): iterable
    {
        foreach (array_keys($this->files) as $path) {
            yield (string) $path;
        }
    }

    public function has(string $path): bool
    {
        return $this->lookup($path) !== null;
    }

    public function read(string $path): string
    {
        $error = "Cannot read distribution file: $path";
        $file = $this->lookup($path) ?? throw new DistributionException($error);

        // Depending on the PHP and libzip versions, failed reads may warn or just return false.
        set_error_handler(static fn () => throw new DistributionException($error), E_WARNING);
        try {
            $contents = $this->contents($file);
        } finally {
            restore_error_handler();
        }

        if ($contents === false) {
            throw new DistributionException($error);
        }

        $this->checkSize($path, strlen($contents));
        return $contents;
    }

    private function lookup(string $path): ?string
    {
        $key = Path::normalize($path);
        return $key === null ? null : ($this->files[$key] ?? null);
    }

    protected function checkSize(string $path, int $size): void
    {
        if ($size > self::MAX_BYTES) {
            throw new DistributionException('File exceeds the ' . self::MAX_MIB . " MiB read limit: $path");
        }
    }

    abstract protected function contents(string $file): string|false;
}
