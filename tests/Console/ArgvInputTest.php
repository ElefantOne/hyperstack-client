<?php

declare(strict_types=1);

use HyperstackClient\Console\ArgvInput;
use HyperstackClient\Exception\CliException;

return [
    'ArgvInput parses the command, flags, repeated options, and defaults' => static function (): void {
        $input = new ArgvInput([
            'bin/hyperstack-client',
            'vms:list',
            '--status=ACTIVE',
            '--tag=alpha',
            '--tag=beta',
            '--all',
        ]);

        test_assert_same('vms:list', $input->command());
        test_assert_true($input->hasFlag('all'));
        test_assert_same('ACTIVE', $input->option('status'));
        test_assert_same('fallback', $input->option('missing', 'fallback'));
        test_assert_same(['alpha', 'beta'], $input->options('tag'));
    },
    'ArgvInput converts integer, boolean, csv, and nullable options' => static function (): void {
        $input = new ArgvInput([
            'bin/hyperstack-client',
            'vms:create',
            '--count=3',
            '--assign-floating-ip=yes',
            '--labels= US,DE ,, CA ',
        ]);

        test_assert_same(3, $input->intOption('count', 1));
        test_assert_same(3, $input->nullableIntOption('count'));
        test_assert_same(true, $input->boolOption('assign-floating-ip'));
        test_assert_same(['US', 'DE', 'CA'], $input->csvOption('labels'));
        test_assert_same(['fallback'], $input->csvOption('missing', ['fallback']));
        test_assert_null($input->boolOption('create-bootable-volume'));
        test_assert_null($input->nullableIntOption('page'));
    },
    'ArgvInput rejects unexpected positional arguments' => static function (): void {
        test_assert_throws(
            CliException::class,
            static fn (): ArgvInput => new ArgvInput([
                'bin/hyperstack-client',
                'vms:list',
                'extra-argument',
            ]),
            'Unexpected argument "extra-argument".',
        );
    },
    'ArgvInput rejects invalid integers and booleans' => static function (): void {
        $input = new ArgvInput([
            'bin/hyperstack-client',
            'vms:create',
            '--count=three',
            '--assign-floating-ip=maybe',
        ]);

        test_assert_throws(
            CliException::class,
            static fn (): int => $input->nullableIntOption('count'),
            'Option --count expects an integer',
        );

        test_assert_throws(
            CliException::class,
            static fn (): ?bool => $input->boolOption('assign-floating-ip'),
            'Option --assign-floating-ip expects a boolean',
        );
    },
    'ArgvInput rejects empty option names' => static function (): void {
        test_assert_throws(
            CliException::class,
            static fn (): ArgvInput => new ArgvInput([
                'bin/hyperstack-client',
                '--=value',
            ]),
            'Encountered an empty option name.',
        );
    },
];
