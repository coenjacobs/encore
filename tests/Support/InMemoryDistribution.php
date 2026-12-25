<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Tests\Support;

use CoenJacobs\Encore\Distribution\Distribution;
use CoenJacobs\Encore\Distribution\DistributionException;

final readonly class InMemoryDistribution implements Distribution
{
    /** @param array<string, string> $files Normalised paths mapped to file contents. */
    public function __construct(private array $files)
    {
    }

    public function paths(): iterable
    {
        return array_keys($this->files);
    }

    public function has(string $path): bool
    {
        return isset($this->files[$path]);
    }

    public function read(string $path): string
    {
        return $this->files[$path] ?? throw new DistributionException("Cannot read $path");
    }
}
