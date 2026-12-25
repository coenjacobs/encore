<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Tests\Unit\Distribution;

use CoenJacobs\Encore\Distribution\Path;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PathTest extends TestCase
{
    #[DataProvider('paths')]
    public function testNormalize(string $path, ?string $expected): void
    {
        self::assertSame($expected, Path::normalize($path));
    }

    /** @return iterable<string, array{string, ?string}> */
    public static function paths(): iterable
    {
        yield 'root' => ['', ''];
        yield 'current directory' => ['.', ''];
        yield 'back to root' => ['plugin/vendor/../..', ''];
        yield 'mixed separators' => ['.\\plugin//vendor/./composer\\..\\Foo.php', 'plugin/vendor/Foo.php'];
        yield 'literal dots and zero' => ['.hidden/.../0/', '.hidden/.../0'];
        yield 'escape then re-enter' => ['plugin/../../plugin/file.php', null];
        yield 'backslash traversal' => ['..\\file.php', null];
        yield 'absolute' => ['/file.php', null];
        yield 'network share' => ['\\\\server\\file.php', null];
        yield 'drive' => ['C:\\file.php', null];
        yield 'drive-relative' => ['dir/../C:file.php', null];
        yield 'stream' => ['php://input', null];
        yield 'null byte' => ["file.php\0.txt", null];
    }
}
