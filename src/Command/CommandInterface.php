<?php

declare(strict_types=1);

namespace HyperstackClient\Command;

use HyperstackClient\Application;
use HyperstackClient\Console\ArgvInput;
use HyperstackClient\Console\Output;

interface CommandInterface
{
    public function name(): string;

    public function description(): string;

    public function execute(ArgvInput $input, Output $output, Application $application): int;
}

