<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Inspection;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Scalar\String_;

final readonly class JetpackInspector extends AbstractInspector
{
    public function supports(Loader $loader): bool
    {
        return $loader->kind === LoaderKind::JetpackClassMap;
    }

    public function inspect(Loader $loader): iterable
    {
        if (!$this->supports($loader)) {
            return;
        }

        $map = $this->returnedMap($loader);
        if ($map instanceof Problem) {
            yield $map;
            return;
        }

        foreach ($map->items as $item) {
            $path = $this->path($item->value);
            if ($path === null) {
                yield new Problem('Expected a Jetpack classmap path', $loader->path, $item->getStartLine());
                continue;
            }

            $className = $item->key instanceof String_ ? $item->key->value : null;
            yield $this->reference($loader, $path, $className);
        }
    }

    private function path(Expr $metadata): ?Expr
    {
        if (!$metadata instanceof Array_) {
            return null;
        }

        foreach ($metadata->items as $field) {
            if ($field->key instanceof String_ && $field->key->value === 'path') {
                return $field->value;
            }
        }

        return null;
    }
}
