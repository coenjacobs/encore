<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Console;

use CoenJacobs\Encore\Check\Checker;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

final class CheckCommand extends Command
{
    public function __construct(private readonly Checker $checker)
    {
        parent::__construct('check');
    }

    protected function configure(): void
    {
        $this->setDescription('Check generated autoloader file references in a plugin distribution.')
            ->addArgument('path', InputArgument::REQUIRED, 'Path to a plugin ZIP or directory');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $path = $input->getArgument('path');
        if (!is_string($path) || $path === '') {
            $output->writeln('Provide a path to a plugin ZIP or directory.');
            return self::INVALID;
        }

        $result = $this->checker->check($path);
        foreach ($result->problems as $problem) {
            $output->writeln($problem->message, OutputInterface::OUTPUT_RAW);
        }

        return $result->exitCode();
    }
}
