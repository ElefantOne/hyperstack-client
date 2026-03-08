<?php

declare(strict_types=1);

namespace HyperstackClient\Console;

final class Output
{
    public const STDOUT = 1;
    public const STDERR = 2;

    public function writeln(string $message, int $stream = self::STDOUT): void
    {
        fwrite($stream === self::STDERR ? STDERR : STDOUT, $message . PHP_EOL);
    }
}

