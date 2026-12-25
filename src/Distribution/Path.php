<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Distribution;

final class Path
{
    /** Return an empty string for the distribution root or null for a path outside it. */
    public static function normalize(string $path): ?string
    {
        $path = str_replace('\\', '/', $path);
        if (str_starts_with($path, '/') || str_contains($path, "\0")) {
            return null;
        }

        $parts = [];
        foreach (explode('/', $path) as $part) {
            if (in_array($part, ['', '.'], true)) {
                continue;
            }

            if ($part === '..') {
                if (array_pop($parts) === null) {
                    return null;
                }
                continue;
            }

            // A drive or stream prefix can also appear after resolving dot segments.
            if ($parts === [] && str_contains($part, ':')) {
                return null;
            }
            $parts[] = $part;
        }

        return implode('/', $parts);
    }
}
