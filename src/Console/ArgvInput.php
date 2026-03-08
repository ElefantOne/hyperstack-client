<?php

declare(strict_types=1);

namespace HyperstackClient\Console;

use HyperstackClient\Exception\CliException;

final class ArgvInput
{
    private ?string $command = null;

    /**
     * @var array<string, list<string>>
     */
    private array $options = [];

    /**
     * @param list<string> $argv
     */
    public function __construct(array $argv)
    {
        $tokens = $argv;
        array_shift($tokens);

        foreach ($tokens as $index => $token) {
            if ($index === 0 && !str_starts_with($token, '--')) {
                $this->command = $token;

                continue;
            }

            if (!str_starts_with($token, '--')) {
                throw new CliException(sprintf('Unexpected argument "%s".', $token));
            }

            $parts = explode('=', substr($token, 2), 2);
            $name = $parts[0];
            $value = $parts[1] ?? 'true';

            if ($name === '') {
                throw new CliException('Encountered an empty option name.');
            }

            $this->options[$name] ??= [];
            $this->options[$name][] = $value;
        }
    }

    public function command(): ?string
    {
        return $this->command;
    }

    public function hasFlag(string $name): bool
    {
        return array_key_exists($name, $this->options);
    }

    public function option(string $name, ?string $default = null): ?string
    {
        return $this->options[$name][0] ?? $default;
    }

    /**
     * @return list<string>
     */
    public function options(string $name): array
    {
        return $this->options[$name] ?? [];
    }

    public function intOption(string $name, int $default): int
    {
        return $this->nullableIntOption($name) ?? $default;
    }

    public function nullableIntOption(string $name): ?int
    {
        $value = $this->option($name);

        if ($value === null) {
            return null;
        }

        if (filter_var($value, FILTER_VALIDATE_INT) === false) {
            throw new CliException(sprintf('Option --%s expects an integer, got "%s".', $name, $value));
        }

        return (int) $value;
    }

    public function boolOption(string $name): ?bool
    {
        $value = $this->option($name);

        if ($value === null) {
            return null;
        }

        $normalized = strtolower($value);

        return match ($normalized) {
            '1', 'true', 'yes', 'on' => true,
            '0', 'false', 'no', 'off' => false,
            default => throw new CliException(sprintf('Option --%s expects a boolean, got "%s".', $name, $value)),
        };
    }

    /**
     * @param list<string> $default
     * @return list<string>
     */
    public function csvOption(string $name, array $default = []): array
    {
        $value = $this->option($name);

        if ($value === null || $value === '') {
            return $default;
        }

        $parts = array_map('trim', explode(',', $value));
        $parts = array_values(array_filter($parts, static fn (string $item): bool => $item !== ''));

        return $parts === [] ? $default : $parts;
    }
}

