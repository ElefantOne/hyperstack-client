<?php

declare(strict_types=1);

namespace HyperstackClient\Config;

use HyperstackClient\Exception\CliException;

final class Environment
{
    private const DEFAULT_BASE_URI = 'https://infrahub-api.nexgencloud.com/v1';

    public function __construct(
        private readonly string $apiKey,
        private readonly string $baseUri,
    ) {
    }

    /**
     * @param array<string, mixed> $env
     * @param array<string, mixed> $server
     */
    public static function fromGlobals(array $env, array $server): self
    {
        return new self(
            apiKey: self::read('HYPERSTACK_API_KEY', $env, $server) ?? '',
            baseUri: rtrim(
                self::read('HYPERSTACK_BASE_URI', $env, $server)
                    ?? self::read('HYPERSTACK_REST_BASE_URI', $env, $server)
                    ?? self::DEFAULT_BASE_URI,
                '/',
            ),
        );
    }

    public function apiKey(): string
    {
        if ($this->apiKey === '') {
            throw new CliException('HYPERSTACK_API_KEY must be set in the environment.');
        }

        return $this->apiKey;
    }

    public function baseUri(): string
    {
        return $this->baseUri;
    }

    /**
     * @param array<string, mixed> $env
     * @param array<string, mixed> $server
     */
    private static function read(string $key, array $env, array $server): ?string
    {
        $value = $env[$key] ?? $server[$key] ?? getenv($key);

        return is_string($value) ? $value : null;
    }
}
