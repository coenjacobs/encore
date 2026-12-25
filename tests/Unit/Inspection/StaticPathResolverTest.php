<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Tests\Unit\Inspection;

use CoenJacobs\Encore\Inspection\Loader;
use CoenJacobs\Encore\Inspection\LoaderDiscovery;
use CoenJacobs\Encore\Inspection\LoaderKind;
use CoenJacobs\Encore\Inspection\StaticPathResolver;
use CoenJacobs\Encore\Tests\Support\InMemoryDistribution;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Stmt\Return_;
use PhpParser\ParserFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class StaticPathResolverTest extends TestCase
{
    public function testResolvesComposerAndMozartAssignmentsIndependently(): void
    {
        $composer = <<<'PHP'
            <?php
            $vendorDir = dirname(__DIR__);
            $baseDir = dirname($vendorDir);
            return array(
                'Stub' => $baseDir . '/tests/Stub.php',
                'Library' => $vendorDir . '/lib/src/Library.php',
            );
            PHP;
        $mozart = <<<'PHP'
            <?php
            $vendorDir = \dirname(__DIR__) . '/';
            $baseDir = dirname($vendorDir, 2);
            return [
                'Prefixed' => $vendorDir . 'Library.php',
                'GlobalClass' => $baseDir . '/classes/GlobalClass.php',
            ];
            PHP;
        $distribution = new InMemoryDistribution([
            'vendor/composer/autoload_classmap.php' => $composer,
            'vendor/shop/extension/libs/composer/autoload_classmap.php' => $composer,
            'plugin/src/Dependencies/composer/autoload_classmap.php' => $mozart,
            'composer/autoload_files.php' => '<?php return [$vendorDir . "/unassigned.php"];',
        ]);

        $resolver = new StaticPathResolver();
        $paths = [];
        foreach ((new LoaderDiscovery())->discover($distribution) as $loader) {
            self::assertInstanceOf(Loader::class, $loader);
            $return = $loader->statements[array_key_last($loader->statements)];
            self::assertInstanceOf(Return_::class, $return);
            self::assertInstanceOf(Array_::class, $return->expr);
            foreach ($return->expr->items as $item) {
                $paths[] = $resolver->resolve($item->value, $loader);
            }
        }

        self::assertSame([
            'tests/Stub.php',
            'vendor/lib/src/Library.php',
            'vendor/shop/extension/tests/Stub.php',
            'vendor/shop/extension/libs/lib/src/Library.php',
            'plugin/src/Dependencies/Library.php',
            'plugin/classes/GlobalClass.php',
            null,
        ], $paths);
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function supportedPaths(): iterable
    {
        yield 'root bootstrap' => [
            'autoload.php', '__DIR__ . "/composer/autoload_real.php"', 'composer/autoload_real.php',
        ];
        yield 'Composer static' => [
            'vendor/composer/autoload_static.php',
            '__DIR__ . "/.." . "/../tests/Stubs/WpCli.php"',
            'tests/Stubs/WpCli.php',
        ];
        yield 'relative literal' => [
            'lib/composer/autoload_real.php', '"Class" . "Loader.php"', 'lib/composer/ClassLoader.php',
        ];
        yield 'mixed separators' => ['lib/composer/map.php', "'..\\helpers/./init.php'", 'lib/helpers/init.php'];
        yield 'nested dirname' => [
            'lib/composer/map.php', 'dirname(\dirname(__DIR__)) . "/src/Foo.php"', 'src/Foo.php',
        ];
        yield 'trailing slash' => ['lib/composer/map.php', 'dirname(__DIR__ . "//", 2) . "/foo.php"', 'foo.php'];
        yield 'root directory' => ['lib/composer/map.php', 'dirname(__DIR__, 2)', ''];
    }

    #[DataProvider('supportedPaths')]
    public function testResolvesRelativeToTheLoader(string $source, string $expression, string $expected): void
    {
        self::assertSame($expected, $this->resolve($source, "return $expression;"));
    }

    /** @return iterable<string, array{string}> */
    public static function unsupportedPaths(): iterable
    {
        yield 'unknown variable' => ['$other = __DIR__; return $other . "/foo.php";'];
        yield 'later assignment' => ['return $baseDir . "/foo.php"; $baseDir = __DIR__;'];
        yield 'self reference' => ['$baseDir = $baseDir; return $baseDir;'];
        yield 'reassigned' => ['$baseDir = __DIR__; $baseDir = getenv("PWD"); return $baseDir;'];
        yield 'dynamic suffix' => ['return __DIR__ . makePath();'];
        yield 'side effect' => ['return exit("must not run");'];
        yield 'constant' => ['return SOME_CONSTANT;'];
        yield 'dynamic function' => ['return $function(__DIR__);'];
        yield 'namespaced function' => ['return namespace\dirname(__DIR__);'];
        yield 'callable' => ['return dirname(...);'];
        yield 'zero levels' => ['return dirname(__DIR__, 0);'];
        yield 'dynamic levels' => ['return dirname(__DIR__, $levels);'];
        yield 'extra argument' => ['return dirname(__DIR__, 2, 1);'];
        yield 'no arguments' => ['return dirname();'];
        yield 'outside via dirname' => ['return dirname(__DIR__, 3) . "/file.php";'];
        yield 'outside via dot segments' => ['return __DIR__ . "/../../../file.php";'];
        yield 'absolute' => ['return "/tmp/outside.php";'];
        yield 'Windows drive' => ["return 'C:\\outside.php';"];
        yield 'stream' => ['return "phar://outside.php";'];
        yield 'NUL' => ['return "foo\x00.php";'];
    }

    #[DataProvider('unsupportedPaths')]
    public function testRejectsUnsupportedExpressionsAndEscapes(string $body): void
    {
        self::assertNull($this->resolve('vendor/composer/autoload_classmap.php', $body));
    }

    private function resolve(string $source, string $body): ?string
    {
        $parser = (new ParserFactory())->createForNewestSupportedVersion();
        $statements = $parser->parse('<?php ' . $body);
        $loader = new Loader($source, LoaderKind::ClassMap, $statements);
        foreach ($statements as $statement) {
            if ($statement instanceof Return_) {
                return (new StaticPathResolver())->resolve($statement->expr, $loader);
            }
        }

        self::fail('Fixture must contain a return statement');
    }
}
