<?php

declare(strict_types=1);

namespace HyperstackClient\Support;

use JsonException;
use HyperstackClient\Exception\CliException;

final class Json
{
    /**
     * @return array<string, mixed>|list<mixed>
     */
    public static function decode(string $json): array
    {
        try {
            /** @var array<string, mixed>|list<mixed>|null $decoded */
            $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new CliException('Failed to decode JSON: ' . $exception->getMessage(), previous: $exception);
        }

        if (!is_array($decoded)) {
            throw new CliException('Expected a JSON object or array.');
        }

        return $decoded;
    }

    /**
     * @param array<string, mixed>|list<mixed> $payload
     */
    public static function encode(array $payload): string
    {
        try {
            return json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new CliException('Failed to encode JSON: ' . $exception->getMessage(), previous: $exception);
        }
    }
}

