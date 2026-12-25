<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Tests\Unit\Distribution;

use CoenJacobs\Encore\Distribution\DefaultDistributionFactory;
use CoenJacobs\Encore\Distribution\Distribution;
use CoenJacobs\Encore\Distribution\DistributionException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ZipArchive;

final class DefaultDistributionFactoryTest extends TestCase
{
    private string $root;
    private DefaultDistributionFactory $factory;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/encore-' . bin2hex(random_bytes(8));
        mkdir($this->root . '/build', 0700, true);
        $this->factory = new DefaultDistributionFactory();
    }

    protected function tearDown(): void
    {
        $directory = new RecursiveDirectoryIterator($this->root, RecursiveDirectoryIterator::SKIP_DOTS);
        foreach (new RecursiveIteratorIterator($directory, RecursiveIteratorIterator::CHILD_FIRST) as $entry) {
            if (!$entry->isLink() && $entry->isDir()) {
                rmdir($entry->getPathname());
                continue;
            }
            unlink($entry->getPathname());
        }
        rmdir($this->root);
    }

    /** @return iterable<string, array{string}> */
    public static function inputs(): iterable
    {
        yield 'directory' => ['build'];
        yield 'ZIP' => ['plugin.zip'];
    }

    #[DataProvider('inputs')]
    public function testIndexPreservesExactNamesAndResolvesRelativeLookups(string $input): void
    {
        $source = '<?php throw new Exception();';
        $distribution = $this->fixture($input, [
            'plugin/src/Foo.php' => $source,
            'plugin/vendor/autoload.php' => '',
            'plugin/.hidden' => 'hidden',
        ]);

        self::assertEqualsCanonicalizing(
            ['plugin/src/Foo.php', 'plugin/vendor/autoload.php', 'plugin/.hidden'],
            iterator_to_array($distribution->paths()),
        );
        self::assertTrue($distribution->has('./plugin//vendor/../src/Foo.php'));
        self::assertSame($source, $distribution->read('plugin\\vendor\\..\\src\\Foo.php'));
        self::assertSame('', $distribution->read('plugin/vendor/autoload.php'));
        self::assertFalse($distribution->has('plugin/src'));
        self::assertFalse($distribution->has('src/Foo.php'));
        self::assertFalse($distribution->has('Plugin/src/Foo.php'));
        self::assertFalse($distribution->has('plugin/src/foo.php'));

        $this->expectException(DistributionException::class);
        $distribution->read('plugin/src/foo.php');
    }

    #[DataProvider('inputs')]
    public function testCannotLeaveAndReenterDistribution(string $input): void
    {
        file_put_contents($this->root . '/outside.php', 'outside');
        $distribution = $this->fixture($input, ['file.php' => 'inside']);

        self::assertFalse($distribution->has('../outside.php'));
        self::assertFalse($distribution->has('dir/../../file.php'));
        self::assertFalse($distribution->has($this->root . '/build/file.php'));
        $this->expectException(DistributionException::class);
        $distribution->read('../outside.php');
    }

    #[DataProvider('inputs')]
    public function testReadLimitDoesNotPreventIndexingLargeFiles(string $input): void
    {
        $distribution = $this->fixture($input, ['loader.php' => str_repeat('x', 16 * 1024 * 1024 + 1)]);
        self::assertTrue($distribution->has('loader.php'));
        $this->expectException(DistributionException::class);
        $this->expectExceptionMessage('16 MiB');
        $distribution->read('loader.php');
    }

    public function testDirectorySkipsFileAndDirectoryLinks(): void
    {
        mkdir($this->root . '/outside');
        file_put_contents($this->root . '/outside/secret.php', 'outside');
        symlink('../outside', $this->root . '/build/vendor');
        symlink('../outside/secret.php', $this->root . '/build/loader.php');

        $distribution = $this->factory->open($this->root . '/build/');
        self::assertSame([], iterator_to_array($distribution->paths()));
        self::assertFalse($distribution->has('vendor/secret.php'));
        self::assertFalse($distribution->has('loader.php'));
    }

    public function testDirectoryRechecksParentLinksBeforeReading(): void
    {
        $distribution = $this->fixture('build', ['src/file.php' => 'inside']);
        self::assertSame('inside', $distribution->read('src/file.php'));
        rename($this->root . '/build/src', $this->root . '/outside');
        symlink('../outside', $this->root . '/build/src');

        $this->expectException(DistributionException::class);
        $distribution->read('src/file.php');
    }

    public function testZipExcludesDirectoriesAndLinksAndReadsOriginalEntryNames(): void
    {
        $archive = $this->archive();
        $archive->addEmptyDir('empty');
        $archive->addFromString('link.php', '../outside.php');
        $archive->setExternalAttributesName('link.php', ZipArchive::OPSYS_UNIX, 0120777 << 16);
        $archive->addFromString('plugin\\vendor\\..\\Foo.php', 'upper');
        $archive->addFromString('plugin/foo.php', 'lower');
        $archive->addFromString('0', 'zero');
        $archive->close();

        $distribution = $this->factory->open($this->root . '/plugin.zip');
        self::assertSame(['plugin/Foo.php', 'plugin/foo.php', '0'], iterator_to_array($distribution->paths()));
        self::assertSame('upper', $distribution->read('plugin/Foo.php'));
        self::assertSame('lower', $distribution->read('plugin/foo.php'));
        self::assertSame('zero', $distribution->read('0'));
    }

    public function testZipRejectsAliasesOfTheSameFile(): void
    {
        $this->expectException(DistributionException::class);
        $this->expectExceptionMessage('Duplicate distribution entry: plugin/file.php');
        $this->fixture('plugin.zip', ['plugin/file.php' => 'one', 'plugin/src/../file.php' => 'two']);
    }

    public function testZipRejectsDuplicateNamesEvenWhenOneEntryIsALink(): void
    {
        $archive = $this->archive();
        $archive->addFromString('link.php', '../outside.php');
        $archive->setExternalAttributesName('link.php', ZipArchive::OPSYS_UNIX, 0120777 << 16);
        $archive->addFromString('file.php', 'source');
        $archive->close();

        // ZipArchive normally overwrites duplicate names. Patch both equal-length headers instead.
        $path = $this->root . '/plugin.zip';
        file_put_contents($path, str_replace('link.php', 'file.php', file_get_contents($path)));

        $this->expectException(DistributionException::class);
        $this->expectExceptionMessage('Duplicate ZIP entry: file.php');
        $this->factory->open($path);
    }

    public function testZipRejectsEscapingEntries(): void
    {
        $this->expectException(DistributionException::class);
        $this->expectExceptionMessage('../outside.php');
        $this->fixture('plugin.zip', ['../outside.php' => 'escape']);
    }

    public function testDamagedZipEntryCannotBeReadAsLoaderSource(): void
    {
        $archive = $this->archive();
        $archive->addFromString('loader.php', 'original');
        $archive->setCompressionName('loader.php', ZipArchive::CM_STORE);
        $archive->close();
        $path = $this->root . '/plugin.zip';
        file_put_contents($path, str_replace('original', 'modified', file_get_contents($path)));

        $distribution = $this->factory->open($path);
        $this->expectException(DistributionException::class);
        $this->expectExceptionMessage('loader.php');
        $distribution->read('loader.php');
    }

    public function testInvalidZipIsReported(): void
    {
        file_put_contents($this->root . '/invalid.zip', 'not a ZIP');
        $this->expectException(DistributionException::class);
        $this->expectExceptionMessage('Cannot open ZIP archive');
        $this->factory->open($this->root . '/invalid.zip');
    }

    public function testMissingInputIsReported(): void
    {
        $this->expectException(DistributionException::class);
        $this->expectExceptionMessage('missing.zip');
        $this->factory->open($this->root . '/missing.zip');
    }

    /** @param array<string, string> $files */
    private function fixture(string $input, array $files): Distribution
    {
        $archive = $input === 'plugin.zip' ? $this->archive() : null;
        foreach ($files as $name => $contents) {
            if ($archive !== null) {
                $archive->addFromString($name, $contents);
                continue;
            }

            $file = $this->root . '/build/' . $name;
            if (!is_dir(dirname($file))) {
                mkdir(dirname($file), 0700, true);
            }
            file_put_contents($file, $contents);
        }
        $archive?->close();

        return $this->factory->open($this->root . '/' . $input);
    }

    private function archive(): ZipArchive
    {
        $archive = new ZipArchive();
        self::assertTrue($archive->open($this->root . '/plugin.zip', ZipArchive::CREATE));
        return $archive;
    }
}
