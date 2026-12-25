<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Inspection;

use PhpParser\Node\Expr;

interface PathResolver
{
    /**
     * Resolve against the loader's directory and local variable assignments.
     * Return a normalised distribution-relative path, or null for unsupported
     * expressions and paths outside the distribution. Never evaluate PHP.
     */
    public function resolve(Expr $expression, Loader $loader): ?string;
}
