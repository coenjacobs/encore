<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Inspection;

use PhpParser\Node\Expr\Array_;
use PhpParser\Node\PropertyItem;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Property;
use PhpParser\NodeFinder;

/** Composer and Mozart emit the same bootstrap and map structures. */
final readonly class ComposerInspector extends AbstractInspector
{
    public function supports(Loader $loader): bool
    {
        return $loader->kind !== LoaderKind::JetpackClassMap;
    }

    public function inspect(Loader $loader): iterable
    {
        return match ($loader->kind) {
            LoaderKind::Bootstrap, LoaderKind::AutoloadReal => $this->requirements($loader),
            LoaderKind::AutoloadStatic => $this->staticMaps($loader),
            LoaderKind::ClassMap, LoaderKind::Files => $this->entries(
                $loader,
                $this->returnedMap($loader),
                $loader->kind === LoaderKind::ClassMap,
            ),
            LoaderKind::JetpackClassMap => [],
        };
    }

    /** @return iterable<FileReference|Problem> */
    private function requirements(Loader $loader): iterable
    {
        foreach ((new BootstrapRequirements())->paths($loader) as $path) {
            yield $this->reference($loader, $path);
        }
    }

    /** @return iterable<FileReference|Problem> */
    private function staticMaps(Loader $loader): iterable
    {
        foreach ($this->staticProperties($loader) as $item) {
            $name = $item->name->toString();
            if ($name !== 'classMap' && $name !== 'files') {
                continue;
            }

            if (!$item->default instanceof Array_) {
                yield new Problem('Expected an array for $' . $name, $loader->path, $item->getStartLine());
                continue;
            }

            foreach ($this->entries($loader, $item->default, $name === 'classMap') as $entry) {
                yield $entry;
            }
        }
    }

    /** @return iterable<PropertyItem> */
    private function staticProperties(Loader $loader): iterable
    {
        foreach ((new NodeFinder())->findInstanceOf($loader->statements, Property::class) as $property) {
            if ($property->isStatic()) {
                yield from $property->props;
            }
        }
    }

    /** @return iterable<FileReference|Problem> */
    private function entries(Loader $loader, Array_|Problem $map, bool $isClassMap): iterable
    {
        if ($map instanceof Problem) {
            yield $map;
            return;
        }

        foreach ($map->items as $item) {
            $className = $isClassMap && $item->key instanceof String_ ? $item->key->value : null;
            yield $this->reference($loader, $item->value, $className);
        }
    }
}
