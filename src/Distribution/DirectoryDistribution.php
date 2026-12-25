<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Distribution;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use UnexpectedValueException;

/** @internal */
final class DirectoryDistribution extends IndexedDistribution
{
    public function __construct(string $root)
    {
        try {
            $directory = new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS);
            $offset = strlen(rtrim($root, DIRECTORY_SEPARATOR)) + 1;
            foreach (new RecursiveIteratorIterator($directory) as $entry) {
                if (!$entry->isLink() && $entry->isFile()) {
                    $file = $entry->getPathname();
                    $this->add(substr($file, $offset), $file);
                }
            }
        } catch (UnexpectedValueException $exception) {
            throw new DistributionException("Cannot index directory: $root", previous: $exception);
        }
    }

    protected function contents(string $file): string|false
    {
        // A file or one of its parent directories may have become a link since indexing.
        clearstatcache(true);
        if (realpath($file) !== $file || !is_file($file)) {
            return false;
        }

        return file_get_contents($file, false, null, 0, self::MAX_BYTES + 1);
    }
}
