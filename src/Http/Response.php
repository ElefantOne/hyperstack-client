<?php

declare(strict_types=1);

namespace HyperstackClient\Http;

use HyperstackClient\Support\Json;

final class Response
{
    public function __construct(
        private readonly int $statusCode,
        private readonly string $body,
    ) {
    }

    public function statusCode(): int
    {
        return $this->statusCode;
    }

    public function body(): string
    {
        return $this->body;
    }

    /**
     * @return array<string, mixed>|list<mixed>
     */
    public function json(): array
    {
        return Json::decode($this->body);
    }
}

