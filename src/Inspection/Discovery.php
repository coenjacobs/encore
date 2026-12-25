<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Inspection;

use CoenJacobs\Encore\Distribution\Distribution;

interface Discovery
{
    /**
     * Yield a problem for an unreadable or malformed candidate and continue.
     *
     * @return iterable<Loader|Problem>
     */
    public function discover(Distribution $distribution): iterable;
}
