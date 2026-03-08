<?php

declare(strict_types=1);

namespace HyperstackClient\Http;

use HyperstackClient\Exception\CliException;

final class CurlHttpClient implements HttpClientInterface
{
    /**
     * @param array<string, string> $headers
     * @param array<string, mixed>|null $json
     */
    public function request(string $method, string $url, array $headers = [], ?array $json = null): Response
    {
        $handle = curl_init($url);

        if ($handle === false) {
            throw new CliException('Failed to initialize cURL.');
        }

        $requestHeaders = [];

        foreach ($headers as $name => $value) {
            $requestHeaders[] = sprintf('%s: %s', $name, $value);
        }

        $body = null;

        if ($json !== null) {
            $body = json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            $requestHeaders[] = 'Content-Type: application/json';
        }

        curl_setopt_array(
            $handle,
            [
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_HTTPHEADER => $requestHeaders,
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 60,
            ],
        );

        $rawBody = curl_exec($handle);

        if ($rawBody === false) {
            $message = curl_error($handle);
            curl_close($handle);

            throw new CliException('HTTP request failed: ' . $message);
        }

        $statusCode = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        curl_close($handle);

        return new Response($statusCode, (string) $rawBody);
    }
}

