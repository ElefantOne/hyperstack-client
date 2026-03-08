<?php

declare(strict_types=1);

use HyperstackClient\Config\Environment;
use HyperstackClient\Exception\CliException;

return [
    'Environment reads values from provided globals and trims trailing slashes' => static function (): void {
        $environment = Environment::fromGlobals(
            [
                'HYPERSTACK_API_KEY' => 'env-api-key',
                'HYPERSTACK_BASE_URI' => 'https://api.example.test/v1///',
            ],
            [],
        );

        test_assert_same('env-api-key', $environment->apiKey());
        test_assert_same('https://api.example.test/v1', $environment->baseUri());
    },
    'Environment falls back to process environment variables' => static function (): void {
        $originalApiKey = getenv('HYPERSTACK_API_KEY');
        $originalBaseUri = getenv('HYPERSTACK_BASE_URI');

        putenv('HYPERSTACK_API_KEY=process-api-key');
        putenv('HYPERSTACK_BASE_URI=https://api.process.test/');

        try {
            $environment = Environment::fromGlobals([], []);

            test_assert_same('process-api-key', $environment->apiKey());
            test_assert_same('https://api.process.test', $environment->baseUri());
        } finally {
            $originalApiKey === false ? putenv('HYPERSTACK_API_KEY') : putenv('HYPERSTACK_API_KEY=' . $originalApiKey);
            $originalBaseUri === false ? putenv('HYPERSTACK_BASE_URI') : putenv('HYPERSTACK_BASE_URI=' . $originalBaseUri);
        }
    },
    'Environment throws when the API key is missing' => static function (): void {
        $environment = Environment::fromGlobals([], []);

        test_assert_throws(
            CliException::class,
            static fn (): string => $environment->apiKey(),
            'HYPERSTACK_API_KEY must be set in the environment.',
        );
    },
];
