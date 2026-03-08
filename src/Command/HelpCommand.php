<?php

declare(strict_types=1);

namespace HyperstackClient\Command;

use HyperstackClient\Application;
use HyperstackClient\Console\ArgvInput;
use HyperstackClient\Console\Output;

final class HelpCommand implements CommandInterface
{
    public function name(): string
    {
        return 'help';
    }

    public function description(): string
    {
        return 'Show help for the CLI.';
    }

    public function execute(ArgvInput $input, Output $output, Application $application): int
    {
        return $application->renderHelp($output);
    }
}

