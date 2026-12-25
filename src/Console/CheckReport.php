<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Console;

use CoenJacobs\Encore\Check\CheckResult;
use CoenJacobs\Encore\Inspection\FileReference;
use CoenJacobs\Encore\Inspection\Problem;

final class CheckReport
{
    /** @return iterable<string> */
    public function lines(CheckResult $result): iterable
    {
        if ($result->exitCode() === 0) {
            yield 'All referenced files were found.';
            return;
        }

        $targets = [];
        foreach ($result->missing as $reference) {
            $targets[$reference->target][] = $reference;
        }
        ksort($targets, SORT_STRING);

        foreach ($targets as $target => $references) {
            yield "  Missing file: $target";
            $matches = $result->caseMatches[$target] ?? [];
            sort($matches, SORT_STRING);
            foreach ($matches as $match) {
                yield "  Found with different case: $match";
            }
            yield from $this->references($references);
            yield '';
        }

        $problems = array_map($this->describe(...), $result->problems);
        sort($problems, SORT_NATURAL);
        yield from array_unique($problems);
    }

    /**
     * @param list<FileReference> $references
     * @return iterable<string>
     */
    private function references(array $references): iterable
    {
        $locations = [];
        $classes = [];
        foreach ($references as $reference) {
            $locations[] = "$reference->source:$reference->line";
            if ($reference->className !== null) {
                $classes[] = $reference->className;
            }
        }

        sort($locations, SORT_NATURAL);
        foreach (array_unique($locations) as $location) {
            yield "  Referenced by: $location";
        }

        sort($classes, SORT_STRING);
        foreach (array_unique($classes) as $class) {
            yield "  Class: $class";
        }
    }

    private function describe(Problem $problem): string
    {
        if ($problem->source === null) {
            return $problem->message;
        }

        $location = $problem->source;
        if ($problem->line !== null) {
            $location .= ":$problem->line";
        }

        return "$location: $problem->message";
    }
}
