<?php

declare(strict_types=1);

use HyperstackClient\Exception\CliException;
use HyperstackClient\Support\Json;

return [
    'Json::decode parses valid JSON' => static function (): void {
        test_assert_same(
            ['name' => 'vm', 'count' => 1],
            Json::decode('{"name":"vm","count":1}'),
        );
    },
    'Json::decode throws for invalid JSON' => static function (): void {
        test_assert_throws(
            CliException::class,
            static fn (): array => Json::decode('{invalid'),
            'Failed to decode JSON',
        );
    },
    'Json::encode pretty-prints arrays' => static function (): void {
        $payload = [
            'url' => 'https://hyperstack.cloud',
            'ok' => true,
        ];

        $encoded = Json::encode($payload);

        test_assert_contains('    "url": "https://hyperstack.cloud",', $encoded);
        test_assert_contains('    "ok": true', $encoded);
    },
];
