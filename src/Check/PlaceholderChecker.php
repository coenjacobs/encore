<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Check;

use CoenJacobs\Encore\Inspection\Problem;

final class PlaceholderChecker implements Checker
{
    public function check(string $path): CheckResult
    {
        $resolved = realpath($path);
        if ($resolved === false || !is_readable($resolved)) {
            return new CheckResult(problems: [new Problem("Cannot read ZIP or directory: $path")]);
        }

        return new CheckResult(problems: [new Problem('Autoloader checks are not yet available in this build.')]);
    }
}
