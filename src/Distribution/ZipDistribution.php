<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Distribution;

use ZipArchive;

/** @internal */
final class ZipDistribution extends IndexedDistribution
{
    private readonly ZipArchive $archive;

    public function __construct(string $path)
    {
        $this->archive = new ZipArchive();
        if ($this->archive->open($path, ZipArchive::RDONLY) !== true) {
            throw new DistributionException("Cannot open ZIP archive: $path");
        }

        for ($index = 0; $index < $this->archive->numFiles; ++$index) {
            $name = $this->archive->getNameIndex($index);
            if ($name === false) {
                throw new DistributionException("Cannot read ZIP entry $index in $path");
            }
            if ($this->isRegularFile($index, $name)) {
                $this->add($name, $name);
            }
        }
    }

    private function isRegularFile(int $index, string $name): bool
    {
        if (str_ends_with($name, '/') || str_ends_with($name, '\\')) {
            return false;
        }

        // Name-based reads must select this entry, even if another entry is a skipped link.
        if ($this->archive->locateName($name) !== $index) {
            throw new DistributionException("Duplicate ZIP entry: $name");
        }

        $system = $attributes = 0;
        if (!$this->archive->getExternalAttributesIndex($index, $system, $attributes)) {
            throw new DistributionException("Cannot read ZIP attributes for $name");
        }

        // UNIX entries can encode links and special files. Some writers omit the type bits.
        $type = ($attributes >> 16) & 0170000;
        return $system !== ZipArchive::OPSYS_UNIX || $type === 0 || $type === 0100000;
    }

    protected function contents(string $file): string|false
    {
        $stat = $this->archive->statName($file);
        if ($stat === false) {
            return false;
        }

        $this->checkSize($file, $stat['size']);
        $contents = $this->archive->getFromName($file, max(1, $stat['size']));
        // libzip can return partial or corrupt data without signalling a read error.
        if ($contents === false || strlen($contents) !== $stat['size'] || crc32($contents) !== $stat['crc']) {
            return false;
        }

        return $contents;
    }
}
