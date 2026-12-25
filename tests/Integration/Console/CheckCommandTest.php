<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Tests\Integration\Console;

use CoenJacobs\Encore\Tests\Support\EncoreCli;
use PHPUnit\Framework\TestCase;

final class CheckCommandTest extends TestCase
{
    public function testUnreadablePathIsReported(): void
    {
        $path = __DIR__ . '/nonexistent-plugin.zip';
        [$status, $output] = (new EncoreCli())->run(['check', $path]);

        self::assertSame(2, $status);
        self::assertStringContainsString($path, $output);
    }

    public function testPathIsRequired(): void
    {
        [$status, $output] = (new EncoreCli())->run(['check']);

        self::assertSame(2, $status);
        self::assertStringContainsString('path', $output);
    }

    public function testCheckingTheWorkingDirectoryNeverLoadsItsAutoloader(): void
    {
        [$status, $output] = (new EncoreCli())->run(['check', '.'], __DIR__ . '/../../Fixtures/WorkingDirectory');

        self::assertSame(2, $status, $output);
        self::assertNotSame('', trim($output));
        self::assertStringNotContainsString('Encore executed', $output);
    }

    public function testHelpDescribesTheInput(): void
    {
        [$status, $output] = (new EncoreCli())->run(['check', '--help']);

        self::assertSame(0, $status);
        self::assertStringContainsString('check <path>', $output);
        self::assertStringContainsString('ZIP or directory', $output);
    }

    public function testVersionIdentifiesEncore(): void
    {
        [$status, $output] = (new EncoreCli())->run(['--version']);

        self::assertSame(0, $status);
        self::assertMatchesRegularExpression('/^Encore \S+/', $output);
        self::assertStringNotContainsString('no-version-set', $output);
    }
}
