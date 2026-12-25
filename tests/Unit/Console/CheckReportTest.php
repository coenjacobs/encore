<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Tests\Unit\Console;

use CoenJacobs\Encore\Check\CheckResult;
use CoenJacobs\Encore\Console\CheckReport;
use CoenJacobs\Encore\Inspection\FileReference;
use CoenJacobs\Encore\Inspection\Problem;
use PHPUnit\Framework\TestCase;

final class CheckReportTest extends TestCase
{
    public function testReportIsStableAndListsEachTargetLocationAndClassOnce(): void
    {
        $references = [
            new FileReference('src/Z.php', 'classmap.php', 3, 'Z'),
            new FileReference('src/A.php', 'static.php', 42, 'B'),
            new FileReference('src/A.php', 'classmap.php', 11, 'B'),
            new FileReference('src/A.php', 'classmap.php', 9, 'A'),
            new FileReference('src/A.php', 'classmap.php', 9, 'A'),
        ];
        $problems = [
            new Problem('Broken map', 'map.php'),
            new Problem('Unresolved path', 'files.php', 12),
            new Problem('Broken map', 'map.php'),
        ];
        $expected = [
            '  Missing file: src/A.php',
            '  Referenced by: classmap.php:9',
            '  Referenced by: classmap.php:11',
            '  Referenced by: static.php:42',
            '  Class: A',
            '  Class: B',
            '',
            '  Missing file: src/Z.php',
            '  Referenced by: classmap.php:3',
            '  Class: Z',
            '',
            'files.php:12: Unresolved path',
            'map.php: Broken map',
        ];

        $report = new CheckReport();
        $result = new CheckResult(3, $references, $problems);
        $reversed = new CheckResult(3, array_reverse($references), array_reverse($problems));

        self::assertSame($expected, iterator_to_array($report->lines($result), false));
        self::assertSame($expected, iterator_to_array($report->lines($reversed), false));
    }
}
