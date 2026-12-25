<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Inspection;

final readonly class FileReference
{
    /** Both paths are distribution-relative. Source lines start at one. */
    public function __construct(
        public string $target,
        public string $source,
        public int $line,
        public ?string $className = null,
    ) {
    }
}
