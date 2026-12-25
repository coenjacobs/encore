<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Inspection;

use PhpParser\Node\Stmt;

final readonly class Loader
{
    /**
     * @param string $path Distribution-relative path of the parsed file.
     * @param list<Stmt> $statements
     */
    public function __construct(
        public string $path,
        public LoaderKind $kind,
        public array $statements,
    ) {
    }
}
