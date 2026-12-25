<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Inspection;

interface Inspector
{
    public function supports(Loader $loader): bool;

    /**
     * Yield a problem for each unresolved required expression and continue.
     *
     * @return iterable<FileReference|Problem>
     */
    public function inspect(Loader $loader): iterable;
}
