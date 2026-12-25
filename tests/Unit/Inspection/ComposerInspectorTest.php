<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Tests\Unit\Inspection;

use CoenJacobs\Encore\Inspection\ComposerInspector;
use CoenJacobs\Encore\Inspection\FileReference;
use CoenJacobs\Encore\Inspection\Loader;
use CoenJacobs\Encore\Inspection\LoaderDiscovery;
use CoenJacobs\Encore\Inspection\Problem;
use CoenJacobs\Encore\Inspection\StaticPathResolver;
use CoenJacobs\Encore\Tests\Support\InMemoryDistribution;
use PHPUnit\Framework\TestCase;

final class ComposerInspectorTest extends TestCase
{
    public function testBootstrapAndRealLoaderFollowOnlyDeclaredRequirements(): void
    {
        $bootstrap = 'src/Dependencies/autoload.php';
        $real = 'src/Dependencies/composer/autoload_real.php';
        self::assertEquals([
            new FileReference($real, $bootstrap, 2),
            new FileReference('src/Dependencies/composer/ClassLoader.php', $real, 4),
            new FileReference('src/Dependencies/composer/autoload_static.php', $real, 7),
        ], $this->inspect([
            $bootstrap => <<<'SOURCE'
                <?php
                require_once __DIR__ . '/composer/autoload_real.php';
                return MozartAutoloaderInitabc::getLoader();
                SOURCE,
            $real => <<<'SOURCE'
                <?php
                class MozartAutoloaderInitabc {
                    public static function loadClassLoader($class) {
                        require __DIR__ . '/ClassLoader.php';
                    }
                    public static function getLoader() {
                        require __DIR__ . '/autoload_static.php';
                        $filesToLoad = \Composer\Autoload\MozartStaticInitabc::$files;
                        $requireFile = \Closure::bind(static function ($fileIdentifier, $file) {
                            if (empty($GLOBALS['__composer_autoload_files'][$fileIdentifier])) {
                                require $file;
                            }
                        }, null, null);
                        foreach ($filesToLoad as $fileIdentifier => $file) {
                            $requireFile($fileIdentifier, $file);
                        }
                    }
                }
                SOURCE,
        ]));
    }

    public function testPlatformAndLegacyMapRequirementsSurviveAnUnresolvedPath(): void
    {
        $real = 'vendor/composer/autoload_real.php';
        self::assertEquals([
            new FileReference('vendor/composer/platform_check.php', $real, 2),
            new Problem('Could not resolve required file path', $real, 3),
            new FileReference('vendor/composer/autoload_files.php', $real, 4),
            new FileReference('vendor/composer/autoload_classmap.php', $real, 8),
        ], $this->inspect([
            $real => <<<'SOURCE'
                <?php
                require __DIR__ . '/platform_check.php';
                require $file;
                $filesToLoad = require __DIR__ . '/autoload_files.php';
                foreach ($filesToLoad as $fileIdentifier => $file) {
                    require $file;
                }
                $classMap = require __DIR__ . '/autoload_classmap.php';
                SOURCE,
        ]));
    }

    public function testDirectStaticFilesLoopDoesNotMaskOtherDynamicRequirements(): void
    {
        $real = 'vendor/composer/autoload_real.php';
        self::assertEquals([
            new Problem('Could not resolve required file path', $real, 6),
        ], $this->inspect([
            $real => <<<'SOURCE'
                <?php
                foreach (\Composer\Autoload\ComposerStaticInitabc::$files as $file) {
                    require $file;
                }
                foreach ($unknown as $file) {
                    require $file;
                }
                SOURCE,
        ]));
    }

    public function testStaticMapsKeepEagerFilesAndClassNamesButIgnoreSearchDirectories(): void
    {
        $source = 'plugin/vendor/composer/autoload_static.php';
        self::assertEquals([
            new FileReference('plugin/vendor/package/helper.php', $source, 5),
            new FileReference('plugin/src/Widget.php', $source, 9, 'Plugin\Widget'),
            new Problem('Could not resolve required file path', $source, 10),
            new FileReference('plugin/src/Widget.php', $source, 11, 'Plugin\Alias'),
        ], $this->inspect([
            $source => <<<'SOURCE'
                <?php
                namespace Composer\Autoload;
                class ComposerStaticInitabc {
                    public static $files = array(
                        'a71e' => __DIR__ . '/..' . '/package/helper.php',
                    );
                    public static $prefixDirsPsr4 = ['Plugin\\' => [__DIR__ . '/../../lib']];
                    public static $classMap = [
                        'Plugin\\Widget' => __DIR__ . '/../..' . '/src/Widget.php',
                        'Unknown' => UNSUPPORTED,
                        'Plugin\\Alias' => __DIR__ . '/../../src/Widget.php',
                    ];
                }
                SOURCE,
        ]));
    }

    public function testStandaloneMozartMapsResolveTheirOwnVendorAndBaseDirectories(): void
    {
        $files = 'plugin/src/Dependencies/composer/autoload_files.php';
        $classes = 'plugin/src/Dependencies/composer/autoload_classmap.php';
        self::assertEquals([
            new FileReference('plugin/src/Dependencies/Demo/functions.php', $files, 3),
            new FileReference('plugin/lib/Legacy.php', $classes, 4, 'Demo_Legacy'),
        ], $this->inspect([
            $files => <<<'SOURCE'
                <?php
                $vendorDir = dirname(__DIR__);
                return array('a71e' => $vendorDir . '/Demo/functions.php');
                SOURCE,
            $classes => <<<'SOURCE'
                <?php
                $vendorDir = dirname(__DIR__);
                $baseDir = dirname($vendorDir, 2);
                return ['Demo_Legacy' => $baseDir . '/lib/Legacy.php'];
                SOURCE,
        ]));
    }

    public function testUnsupportedMapsAndBootstrapDoNotHideLaterReferences(): void
    {
        $bootstrap = 'vendor/autoload.php';
        $files = 'vendor/composer/autoload_files.php';
        $static = 'vendor/composer/autoload_static.php';
        self::assertEquals([
            new Problem('Could not resolve required file path', $bootstrap, 3),
            new Problem('Expected an array in the returned map', $files, 1),
            new Problem('Expected an array for $classMap', $static, 3),
            new FileReference('vendor/composer/helper.php', $static, 4),
        ], $this->inspect([
            $bootstrap => <<<'SOURCE'
                <?php
                // autoload.php @generated by Composer
                require_once getenv('LOADER');
                SOURCE,
            $files => '<?php return generatedFiles();',
            $static => <<<'SOURCE'
                <?php
                class MozartStaticInitabc {
                    public static $classMap = SOME_CONSTANT;
                    public static $files = [__DIR__ . '/helper.php'];
                }
                SOURCE,
        ]));
    }

    /**
     * @param array<string, string> $files
     * @return list<FileReference|Problem>
     */
    private function inspect(array $files): array
    {
        $inspector = new ComposerInspector(new StaticPathResolver());
        $results = [];
        foreach ((new LoaderDiscovery())->discover(new InMemoryDistribution($files)) as $loader) {
            self::assertInstanceOf(Loader::class, $loader);
            self::assertTrue($inspector->supports($loader));
            foreach ($inspector->inspect($loader) as $result) {
                $results[] = $result;
            }
        }

        return $results;
    }
}
