<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Inspection;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Stmt\Return_;

abstract readonly class AbstractInspector implements Inspector
{
    public function __construct(private PathResolver $resolver)
    {
    }

    protected function returnedMap(Loader $loader): Array_|Problem
    {
        foreach ($loader->statements as $statement) {
            if ($statement instanceof Return_) {
                return $statement->expr instanceof Array_
                    ? $statement->expr
                    : new Problem('Expected an array in the returned map', $loader->path, $statement->getStartLine());
            }
        }

        return new Problem('No returned map found', $loader->path);
    }

    protected function reference(Loader $loader, Expr $path, ?string $className = null): FileReference|Problem
    {
        $target = $this->resolver->resolve($path, $loader);
        if ($target === null) {
            return new Problem('Could not resolve required file path', $loader->path, $path->getStartLine());
        }

        return new FileReference($target, $loader->path, $path->getStartLine(), $className);
    }
}
