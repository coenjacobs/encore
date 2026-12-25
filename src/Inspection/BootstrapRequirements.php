<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Inspection;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Include_;
use PhpParser\Node\Expr\StaticPropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\Node\VarLikeIdentifier;
use PhpParser\NodeFinder;

final class BootstrapRequirements
{
    /** @return iterable<Expr> */
    public function paths(Loader $loader): iterable
    {
        $finder = new NodeFinder();
        foreach ($finder->findInstanceOf($loader->statements, Include_::class) as $include) {
            if ($loader->kind === LoaderKind::AutoloadReal && $this->isEagerFile($include->expr, $loader)) {
                continue;
            }

            yield $include->expr;
        }
    }

    /**
     * The generated helper or loop requires each entry from the files map.
     * Check those paths at registration, but still report unrelated dynamic requires.
     */
    private function isEagerFile(Expr $path, Loader $loader): bool
    {
        if (!$this->isVariable($path, 'file')) {
            return false;
        }

        $finder = new NodeFinder();
        foreach ($finder->find($loader->statements, $this->loadsFiles(...)) as $scope) {
            if ($finder->findFirst($scope, static fn (Node $node): bool => $node === $path) !== null) {
                return true;
            }
        }

        return false;
    }

    private function loadsFiles(Node $node): bool
    {
        if ($node instanceof FunctionLike) {
            $params = $node->getParams();
            return count($params) === 2
                && $this->isVariable($params[0]->var, 'fileIdentifier')
                && $this->isVariable($params[1]->var, 'file');
        }

        return $node instanceof Foreach_
            && $this->isVariable($node->valueVar, 'file')
            && $this->isFilesMap($node->expr);
    }

    private function isFilesMap(Expr $source): bool
    {
        return $this->isVariable($source, 'filesToLoad')
            || $this->isVariable($source, 'files')
            || ($source instanceof StaticPropertyFetch
                && $source->name instanceof VarLikeIdentifier
                && $source->name->toString() === 'files');
    }

    private function isVariable(Expr $expr, string $name): bool
    {
        return $expr instanceof Variable && $expr->name === $name;
    }
}
