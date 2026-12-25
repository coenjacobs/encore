<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Distribution;

final class DefaultDistributionFactory implements DistributionFactory
{
    public function open(string $path): Distribution
    {
        if ($path === '' || str_contains($path, "\0")) {
            throw new DistributionException('Invalid distribution path.');
        }

        $location = realpath($path);
        if ($location === false || !is_readable($location)) {
            throw new DistributionException("Cannot read distribution: $path");
        }

        if (is_dir($location)) {
            return new DirectoryDistribution($location);
        }
        if (is_file($location)) {
            return new ZipDistribution($location);
        }

        throw new DistributionException("Expected a directory or ZIP file: $path");
    }
}
