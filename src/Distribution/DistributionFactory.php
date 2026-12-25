<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Distribution;

interface DistributionFactory
{
    /** @throws DistributionException If the ZIP or directory cannot be indexed. */
    public function open(string $path): Distribution;
}
