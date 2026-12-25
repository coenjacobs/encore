<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Distribution;

/**
 * Paths are relative to the distribution root, slash-separated and case-sensitive.
 * Lookups must never leave the distribution, even through symlinks or "..".
 */
interface Distribution
{
    /** @return iterable<string> Normalised paths to files, excluding directories. */
    public function paths(): iterable;

    public function has(string $path): bool;

    /** @throws DistributionException If the file cannot be read. */
    public function read(string $path): string;
}
