<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Inspection;

use CoenJacobs\Encore\Distribution\Path;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Scalar;
use PhpParser\Node\Stmt\Expression;

final class StaticPathResolver implements PathResolver
{
    /** @SuppressWarnings("PHPMD.StaticAccess") */
    public function resolve(Expr $expression, Loader $loader): ?string
    {
        // Keep a leading dot so dirname() can reach the root without going past it.
        $directory = dirname('./' . $loader->path);
        $variables = [];
        foreach ($loader->statements as $statement) {
            if ($statement->getEndFilePos() >= $expression->getStartFilePos()) {
                break;
            }
            if (!$statement instanceof Expression || !$statement->expr instanceof Expr\Assign) {
                continue;
            }

            $assignment = $statement->expr;
            $name = $this->variable($assignment->var);
            if ($name !== null) {
                $variables[$name] = $this->path($assignment->expr, $directory, $variables);
            }
        }

        $path = $this->path($expression, $directory, $variables);
        return $path === null ? null : Path::normalize($path);
    }

    private function variable(Expr $expression): ?string
    {
        if (!$expression instanceof Expr\Variable) {
            return null;
        }

        return in_array($expression->name, ['vendorDir', 'baseDir'], true) ? $expression->name : null;
    }

    /** @param array<string, string|null> $variables */
    private function path(Expr $expression, string $directory, array $variables): ?string
    {
        // Generated paths start with a single directory expression followed by literal fragments.
        $suffix = '';
        while ($expression instanceof Expr\BinaryOp\Concat) {
            if (!$expression->right instanceof Scalar\String_) {
                return null;
            }
            $suffix = $expression->right->value . $suffix;
            $expression = $expression->left;
        }

        if ($expression instanceof Scalar\String_) {
            $literal = str_replace('\\', '/', $expression->value . $suffix);
            return preg_match('~^(?:/|[^/]*:)~', $literal) ? null : $directory . '/' . $literal;
        }

        $base = match (true) {
            $expression instanceof Scalar\MagicConst\Dir => $directory,
            $expression instanceof Expr\Variable && is_string($expression->name)
                => $variables[$expression->name] ?? null,
            $expression instanceof Expr\FuncCall => $this->dirname($expression, $directory, $variables),
            default => null,
        };

        return $base === null ? null : $base . $suffix;
    }

    /** @param array<string, string|null> $variables */
    private function dirname(Expr\FuncCall $call, string $directory, array $variables): ?string
    {
        if ($call->name instanceof Expr || strtolower(ltrim($call->name->toCodeString(), '\\')) !== 'dirname') {
            return null;
        }

        $arguments = $this->dirnameArguments($call);
        if ($arguments === null || $arguments[1] < 1) {
            return null;
        }
        [$target, $levels] = $arguments;
        $path = $this->path($target, $directory, $variables);
        if ($path === null || str_contains($path, "\0")) {
            return null;
        }

        $path = preg_replace('~/+~', '/', str_replace('\\', '/', $path));
        if ($path === null || $levels > substr_count(rtrim($path, '/'), '/')) {
            return null;
        }

        return dirname($path, $levels);
    }

    /** @return array{Expr, int}|null */
    private function dirnameArguments(Expr\FuncCall $call): ?array
    {
        $arguments = $call->getRawArgs();
        if (!in_array(count($arguments), [1, 2], true)) {
            return null;
        }
        foreach ($arguments as $argument) {
            if (!$argument instanceof Arg || $argument->name !== null || $argument->unpack || $argument->byRef) {
                return null;
            }
        }

        $levels = $arguments[1]->value ?? null;
        if ($levels === null) {
            return [$arguments[0]->value, 1];
        }

        return $levels instanceof Scalar\Int_ ? [$arguments[0]->value, $levels->value] : null;
    }
}
