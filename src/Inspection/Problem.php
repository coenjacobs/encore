<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Inspection;

/** A reason the check could not be completed. */
final readonly class Problem
{
    public function __construct(
        public string $message,
        public ?string $source = null,
        public ?int $line = null,
    ) {
    }
}
