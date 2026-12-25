<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Tests\Unit\Inspection;

use CoenJacobs\Encore\Inspection\ComposerInspector;
use CoenJacobs\Encore\Inspection\FileReference;
use CoenJacobs\Encore\Inspection\JetpackInspector;
use CoenJacobs\Encore\Inspection\Loader;
use CoenJacobs\Encore\Inspection\LoaderDiscovery;
use CoenJacobs\Encore\Inspection\Problem;
use CoenJacobs\Encore\Inspection\StaticPathResolver;
use CoenJacobs\Encore\Tests\Support\InMemoryDistribution;
use PHPUnit\Framework\TestCase;

final class JetpackInspectorTest extends TestCase
{
    public function testJetpackRetainsBothMissingClassesAlongsideACleanComposerMap(): void
    {
        $composerMap = 'vendor/composer/autoload_classmap.php';
        $jetpackMap = 'vendor/composer/jetpack_autoload_classmap.php';
        $stub = 'tests/phpunit/Stubs/WpCliClasses.php';
        $distribution = new InMemoryDistribution([
            'vendor/package/Library.php' => '<?php',
            $composerMap => <<<'SOURCE'
                <?php
                $vendorDir = dirname(__DIR__);
                return ['Library' => $vendorDir . '/package/Library.php'];
                SOURCE,
            $jetpackMap => <<<'SOURCE'
                <?php
                $vendorDir = dirname(__DIR__);
                $baseDir = dirname($vendorDir);
                return array(
                    'Library' => array('path' => $vendorDir . '/package/Library.php', 'version' => '1.0'),
                    'WP_CLI' => array(
                        'version' => '0.6.0.0',
                        'path' => $baseDir . '/tests/phpunit/Stubs/WpCliClasses.php'
                    ),
                    'WP_CLI_Command' => array(
                        'version' => '0.6.0.0',
                        'path' => $baseDir . '/tests/phpunit/Stubs/WpCliClasses.php'
                    ),
                );
                SOURCE,
        ]);

        [$composer, $jetpack] = iterator_to_array((new LoaderDiscovery())->discover($distribution));
        self::assertInstanceOf(Loader::class, $composer);
        self::assertInstanceOf(Loader::class, $jetpack);

        $resolver = new StaticPathResolver();
        $standard = new ComposerInspector($resolver);
        $inspector = new JetpackInspector($resolver);
        self::assertTrue($inspector->supports($jetpack));
        self::assertFalse($inspector->supports($composer));
        self::assertFalse($standard->supports($jetpack));
        self::assertEquals([
            new FileReference('vendor/package/Library.php', $composerMap, 3, 'Library'),
        ], iterator_to_array($standard->inspect($composer)));
        self::assertEquals([
            new FileReference('vendor/package/Library.php', $jetpackMap, 5, 'Library'),
            new FileReference($stub, $jetpackMap, 8, 'WP_CLI'),
            new FileReference($stub, $jetpackMap, 12, 'WP_CLI_Command'),
        ], iterator_to_array($inspector->inspect($jetpack)));
    }

    public function testMissingOrUnsupportedPathsDoNotHideLaterClasses(): void
    {
        $source = 'plugin/jetpack_autoload_classmap.php';
        $distribution = new InMemoryDistribution([
            $source => <<<'SOURCE'
                <?php
                return [
                    'NoPath' => ['version' => '1.0'],
                    'Dynamic' => ['path' => lookup()],
                    'Invalid' => 'file.php',
                    'Valid' => ['path' => __DIR__ . '/Valid.php'],
                ];
                SOURCE,
        ]);
        [$loader] = iterator_to_array((new LoaderDiscovery())->discover($distribution));
        self::assertInstanceOf(Loader::class, $loader);

        $inspector = new JetpackInspector(new StaticPathResolver());
        self::assertEquals([
            new Problem('Expected a Jetpack classmap path', $source, 3),
            new Problem('Could not resolve required file path', $source, 4),
            new Problem('Expected a Jetpack classmap path', $source, 5),
            new FileReference('plugin/Valid.php', $source, 6, 'Valid'),
        ], iterator_to_array($inspector->inspect($loader)));
    }
}
