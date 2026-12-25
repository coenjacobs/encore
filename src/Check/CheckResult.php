<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Check;

use CoenJacobs\Encore\Inspection\FileReference;
use CoenJacobs\Encore\Inspection\Problem;

final readonly class CheckResult
{
    /**
     * @param int $checked Number of supported loaders or maps inspected.
     * @param list<FileReference> $missing All references to missing or incorrectly cased paths.
     * @param list<Problem> $problems
     * @param array<string, list<string>> $caseMatches Alternate spellings indexed by missing target.
     */
    public function __construct(
        public int $checked = 0,
        public array $missing = [],
        public array $problems = [],
        public array $caseMatches = [],
    ) {
    }

    public function exitCode(): int
    {
        if ($this->checked < 1 || $this->problems !== []) {
            return 2;
        }

        return $this->missing === [] ? 0 : 1;
    }
}
