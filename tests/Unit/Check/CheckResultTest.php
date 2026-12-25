<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Tests\Unit\Check;

use CoenJacobs\Encore\Check\CheckResult;
use CoenJacobs\Encore\Inspection\FileReference;
use CoenJacobs\Encore\Inspection\Problem;
use PHPUnit\Framework\TestCase;

final class CheckResultTest extends TestCase
{
    public function testSuccessRequiresAtLeastOneCheckedLoader(): void
    {
        self::assertSame(2, (new CheckResult())->exitCode());
        self::assertSame(0, (new CheckResult(checked: 1))->exitCode());
    }

    public function testMissingReferencesFailTheCheck(): void
    {
        $missing = new FileReference('src/Foo.php', 'vendor/composer/autoload_classmap.php', 42, 'Foo');

        self::assertSame(1, (new CheckResult(1, [$missing]))->exitCode());
    }

    public function testAnIncompleteCheckPreservesConfirmedFindings(): void
    {
        $missing = new FileReference('src/Foo.php', 'vendor/composer/autoload_classmap.php', 42, 'Foo');
        $problem = new Problem('Unsupported path expression', 'vendor/composer/autoload_files.php', 5);
        $result = new CheckResult(2, [$missing], [$problem]);

        self::assertSame(2, $result->exitCode());
        self::assertSame([$missing], $result->missing);
        self::assertSame([$problem], $result->problems);
    }
}
