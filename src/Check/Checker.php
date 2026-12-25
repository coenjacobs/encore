<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Check;

interface Checker
{
    /** Check a ZIP or directory, returning input errors as problems. */
    public function check(string $path): CheckResult;
}
