<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Tests\Integration\Console;

use CoenJacobs\Encore\Tests\Support\EncoreCli;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ZipArchive;

final class DistributionCheckTest extends TestCase
{
    public function testPlatformCheckIsOnlyRequiredWhenReferenced(): void
    {
        $optional = $this->checkFixture('PlatformOptional', 0);
        self::assertStringContainsString('All referenced files were found.', $optional);

        $missing = $this->checkFixture('PlatformMissing', 1);
        self::assertStringContainsString('Missing file: vendor/composer/platform_check.php', $missing);
        self::assertStringContainsString('Referenced by: vendor/composer/autoload_real.php:7', $missing);

        self::assertSame($optional, $this->checkFixture('PlatformRestored', 0));
    }

    public function testSharedComposerTargetKeepsBothLocationsAndOneClass(): void
    {
        $output = $this->checkFixture('SharedClass', 1);

        self::assertSame(1, substr_count($output, 'Missing file: src/Widget.php'));
        self::assertSame(1, substr_count($output, 'Class: Example\\Widget'));
        self::assertStringContainsString('Referenced by: vendor/composer/autoload_classmap.php:7', $output);
        self::assertStringContainsString('Referenced by: vendor/composer/autoload_static.php:8', $output);
    }

    public function testJetpackReportsBothClassesSharingAnOmittedStubAlongsideACleanComposerMap(): void
    {
        $output = $this->checkFixture('Jetpack', 1);

        self::assertSame(1, substr_count($output, 'Missing file:'));
        self::assertSame(1, substr_count($output, 'tests/Stubs/WpCli.php'));
        self::assertStringContainsString('Referenced by: vendor/composer/jetpack_autoload_classmap.php:7', $output);
        self::assertStringContainsString('Referenced by: vendor/composer/jetpack_autoload_classmap.php:8', $output);
        self::assertStringContainsString('Class: WP_CLI' . PHP_EOL, $output);
        self::assertStringContainsString('Class: WP_CLI_Command' . PHP_EOL, $output);
    }

    public function testNestedMozartClassAndComposerHelperAreCheckedIndependently(): void
    {
        $output = $this->checkFixture('Mixed', 1);

        self::assertSame(2, substr_count($output, 'Missing file:'));
        self::assertStringContainsString('Missing file: plugin/src/Dependencies/Parser.php', $output);
        self::assertStringContainsString('Found with different case: plugin/src/Dependencies/parser.php', $output);
        self::assertStringContainsString(
            'Referenced by: plugin/src/Dependencies/composer/autoload_static.php:10',
            $output,
        );
        self::assertStringContainsString('Class: Prefixed\\Parser', $output);
        self::assertStringContainsString('Missing file: plugin/vendor/example/lib/helpers.php', $output);
        self::assertStringContainsString('Referenced by: plugin/vendor/composer/autoload_files.php:6', $output);
    }

    public function testUnresolvedPathPreservesConfirmedFindings(): void
    {
        $output = $this->checkFixture('Incomplete', 2);

        self::assertStringContainsString('Missing file: vendor/composer/Missing.php', $output);
        self::assertStringContainsString('Class: Missing', $output);
        self::assertStringContainsString(
            'vendor/composer/autoload_classmap.php:6: Could not resolve required file path',
            $output,
        );
    }

    public function testNoSupportedLoaderExplainsThatNothingWasChecked(): void
    {
        $output = $this->checkFixture('WorkingDirectory', 2);

        self::assertStringContainsString('No supported autoloader or map found. Nothing was checked.', $output);
    }

    public function testCorruptZipExplainsWhyTheCheckFailed(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'encore-');
        try {
            file_put_contents($path, 'not a ZIP');
            [$status, $output] = (new EncoreCli())->run(['check', $path]);

            self::assertSame(2, $status);
            self::assertStringContainsString('Cannot open ZIP archive', $output);
        } finally {
            unlink($path);
        }
    }

    private function checkFixture(string $name, int $expectedStatus): string
    {
        $directory = __DIR__ . '/../../Fixtures/' . $name;
        $cli = new EncoreCli();
        [$status, $output] = $cli->run(['check', '.'], $directory);
        self::assertSame($expectedStatus, $status, $output);
        self::assertStringNotContainsString('Encore executed', $output);

        $path = tempnam(sys_get_temp_dir(), 'encore-');
        try {
            $archive = new ZipArchive();
            self::assertTrue($archive->open($path, ZipArchive::OVERWRITE));
            $files = new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS);
            foreach (new RecursiveIteratorIterator($files) as $entry) {
                $file = $entry->getPathname();
                $relative = substr($file, strlen($directory) + 1);
                self::assertTrue($archive->addFile($file, str_replace('\\', '/', $relative)));
            }
            self::assertTrue($archive->close());
            self::assertSame([$status, $output], $cli->run(['check', $path], $directory));
        } finally {
            unlink($path);
        }

        return $output;
    }
}
