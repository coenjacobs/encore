<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Check;

use CoenJacobs\Encore\Distribution\Distribution;
use CoenJacobs\Encore\Distribution\DistributionException;
use CoenJacobs\Encore\Distribution\DistributionFactory;
use CoenJacobs\Encore\Inspection\Discovery;
use CoenJacobs\Encore\Inspection\FileReference;
use CoenJacobs\Encore\Inspection\Inspector;
use CoenJacobs\Encore\Inspection\Loader;
use CoenJacobs\Encore\Inspection\Problem;

final readonly class DistributionChecker implements Checker
{
    /** @param list<Inspector> $inspectors */
    public function __construct(
        private DistributionFactory $factory,
        private Discovery $discovery,
        private array $inspectors,
    ) {
    }

    public function check(string $path): CheckResult
    {
        try {
            $distribution = $this->factory->open($path);
        } catch (DistributionException $exception) {
            return new CheckResult(problems: [new Problem($exception->getMessage())]);
        }

        return $this->inspect($distribution);
    }

    private function inspect(Distribution $distribution): CheckResult
    {
        $checked = 0;
        $missing = [];
        $problems = [];
        foreach ($this->discovery->discover($distribution) as $loader) {
            if ($loader instanceof Problem) {
                $problems[] = $loader;
                continue;
            }

            $inspector = $this->inspectorFor($loader);
            if ($inspector === null) {
                $problems[] = new Problem('No inspector available for this loader', $loader->path);
                continue;
            }

            ++$checked;
            foreach ($inspector->inspect($loader) as $entry) {
                if ($entry instanceof Problem) {
                    $problems[] = $entry;
                } elseif (!$distribution->has($entry->target)) {
                    $missing[] = $entry;
                }
            }
        }

        if ($checked === 0 && $problems === []) {
            $problems[] = new Problem('No supported autoloader or map found. Nothing was checked.');
        }

        return new CheckResult($checked, $missing, $problems, $this->caseMatches($distribution, $missing));
    }

    private function inspectorFor(Loader $loader): ?Inspector
    {
        foreach ($this->inspectors as $inspector) {
            if ($inspector->supports($loader)) {
                return $inspector;
            }
        }

        return null;
    }

    /**
     * Only look for alternate spellings after exact lookups have failed.
     *
     * @param list<FileReference> $missing
     * @return array<string, list<string>>
     */
    private function caseMatches(Distribution $distribution, array $missing): array
    {
        if ($missing === []) {
            return [];
        }

        $expected = [];
        foreach ($missing as $reference) {
            $expected[strtolower($reference->target)][$reference->target] = $reference->target;
        }

        $matches = [];
        foreach ($distribution->paths() as $path) {
            foreach ($expected[strtolower($path)] ?? [] as $target) {
                $matches[$target][] = $path;
            }
        }

        return $matches;
    }
}
