<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Tests\Support;

use RuntimeException;

final class EncoreCli
{
    /**
     * @param list<string> $arguments
     * @return array{int, string} Exit code and combined output.
     */
    public function run(array $arguments, ?string $directory = null): array
    {
        $process = proc_open(
            [PHP_BINARY, __DIR__ . '/../../bin/encore', ...$arguments],
            [1 => ['pipe', 'w'], 2 => ['redirect', 1]],
            $pipes,
            $directory,
        );
        if (!is_resource($process)) {
            throw new RuntimeException('Could not start Encore.');
        }

        $output = stream_get_contents($pipes[1]);
        fclose($pipes[1]);

        return [proc_close($process), (string) $output];
    }
}
