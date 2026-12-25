<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Tests\Unit\Check;

use CoenJacobs\Encore\Check\DistributionChecker;
use CoenJacobs\Encore\Distribution\DistributionException;
use CoenJacobs\Encore\Distribution\DistributionFactory;
use CoenJacobs\Encore\Inspection\Discovery;
use CoenJacobs\Encore\Inspection\FileReference;
use CoenJacobs\Encore\Inspection\Inspector;
use CoenJacobs\Encore\Inspection\Loader;
use CoenJacobs\Encore\Inspection\LoaderKind;
use CoenJacobs\Encore\Inspection\Problem;
use CoenJacobs\Encore\Tests\Support\InMemoryDistribution;
use PHPUnit\Framework\TestCase;

final class DistributionCheckerTest extends TestCase
{
    public function testChecksExactCaseAndKeepsAllReferencesToMissingTargets(): void
    {
        $map = new Loader('vendor/composer/autoload_classmap.php', LoaderKind::ClassMap, []);
        $first = new FileReference('src/Foo.php', $map->path, 8, 'Foo');
        $second = new FileReference('src/Foo.php', $map->path, 9, 'FooAlias');
        $ignored = $this->createMock(Inspector::class);
        $ignored->method('supports')->willReturn(false);
        $ignored->expects(self::never())->method('inspect');
        $inspector = $this->createMock(Inspector::class);
        $inspector->method('supports')->willReturn(true);
        $inspector->expects(self::once())->method('inspect')->with($map)->willReturn([
            $first,
            new FileReference('src/Bar.php', $map->path, 7, 'Bar'),
            $second,
        ]);

        $result = $this->checker([$map], [$ignored, $inspector])->check('plugin.zip');

        self::assertSame(1, $result->exitCode());
        self::assertSame(1, $result->checked);
        self::assertSame([$first, $second], $result->missing);
        self::assertSame(['src/Foo.php' => ['src/foo.php']], $result->caseMatches);
    }

    public function testContinuesAfterDiscoveryAndInspectionProblems(): void
    {
        $map = new Loader('autoload_classmap.php', LoaderKind::ClassMap, []);
        $files = new Loader('autoload_files.php', LoaderKind::Files, []);
        $parseError = new Problem('Parse error', 'autoload_real.php', 3);
        $unresolved = new Problem('Unsupported path expression', $map->path, 7);
        $missing = new FileReference('missing.php', $files->path, 10);
        $inspector = $this->createStub(Inspector::class);
        $inspector->method('supports')->willReturn(true);
        $inspector->method('inspect')->willReturnMap([[$map, [$unresolved]], [$files, [$missing]]]);

        $result = $this->checker([$parseError, $map, $files], [$inspector])->check('plugin.zip');

        self::assertSame(2, $result->exitCode());
        self::assertSame(2, $result->checked);
        self::assertSame([$parseError, $unresolved], $result->problems);
        self::assertSame([$missing], $result->missing);
        self::assertSame([], $result->caseMatches);
    }

    public function testAnUnrecognisedDistributionExplainsWhyNothingWasChecked(): void
    {
        $result = $this->checker([], [])->check('plugin.zip');

        self::assertSame(2, $result->exitCode());
        self::assertSame(0, $result->checked);
        self::assertStringContainsString('No supported autoloader', $result->problems[0]->message);
    }

    public function testInputErrorIsReturnedWithoutAnExtraNoLoaderWarning(): void
    {
        $factory = $this->createStub(DistributionFactory::class);
        $factory->method('open')->willThrowException(new DistributionException('Invalid ZIP'));
        $checker = new DistributionChecker($factory, $this->createStub(Discovery::class), []);

        $result = $checker->check('broken.zip');

        self::assertSame(2, $result->exitCode());
        self::assertEquals([new Problem('Invalid ZIP')], $result->problems);
    }

    /**
     * @param list<Loader|Problem> $candidates
     * @param list<Inspector> $inspectors
     */
    private function checker(array $candidates, array $inspectors): DistributionChecker
    {
        $distribution = new InMemoryDistribution(['src/foo.php' => '', 'src/Bar.php' => '']);
        $factory = $this->createMock(DistributionFactory::class);
        $factory->expects(self::once())->method('open')->with('plugin.zip')->willReturn($distribution);
        $discovery = $this->createMock(Discovery::class);
        $discovery->expects(self::once())->method('discover')->with($distribution)->willReturn($candidates);

        return new DistributionChecker($factory, $discovery, $inspectors);
    }
}
