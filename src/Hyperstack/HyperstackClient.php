<?php

declare(strict_types=1);

namespace HyperstackClient\Hyperstack;

use HyperstackClient\Config\Environment;
use HyperstackClient\Exception\ApiException;
use HyperstackClient\Http\HttpClientInterface;
use HyperstackClient\Http\Response;
use HyperstackClient\Support\Json;
use Throwable;

final class HyperstackClient
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly Environment $environment,
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    public function listVirtualMachines(array $filters = []): array
    {
        $query = http_build_query(
            array_filter(
                $filters,
                static fn (mixed $value): bool => $value !== null && $value !== [] && $value !== '',
            ),
        );

        $url = $this->environment->baseUri() . '/core/virtual-machines';

        if ($query !== '') {
            $url .= '?' . $query;
        }

        $response = $this->request('GET', $url);

        return $this->extractList($response->json(), ['instances', 'items', 'results', 'data']);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function createVirtualMachines(CreateVirtualMachineRequest $request): array
    {
        $response = $this->request(
            'POST',
            $this->environment->baseUri() . '/core/virtual-machines',
            $request->toArray(),
        );

        return $this->extractList($response->json(), ['instances', 'items', 'results', 'data']);
    }

    public function deleteVirtualMachine(string $virtualMachineId): void
    {
        $this->request(
            'DELETE',
            $this->environment->baseUri() . '/core/virtual-machines/' . rawurlencode($virtualMachineId),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listFlavors(): array
    {
        $response = $this->request(
            'GET',
            $this->environment->baseUri() . '/core/flavors',
        );

        return $this->extractList($response->json(), ['flavors', 'items', 'results', 'data']);
    }

    /**
     * @param array<string, mixed>|null $json
     */
    private function request(string $method, string $url, ?array $json = null): Response
    {
        $response = $this->httpClient->request(
            $method,
            $url,
            [
                'Accept' => 'application/json',
                'api_key' => $this->environment->apiKey(),
            ],
            $json,
        );

        if ($response->statusCode() >= 400) {
            throw new ApiException(
                'Request failed.',
                $response->statusCode(),
                $response->body(),
            );
        }

        if (trim($response->body()) === '') {
            return $response;
        }

        try {
            $payload = Json::decode($response->body());
        } catch (Throwable) {
            return $response;
        }

        if (($payload['status'] ?? true) === false) {
            throw new ApiException(
                (string) ($payload['message'] ?? 'Hyperstack reported a failed request.'),
                $response->statusCode(),
                $response->body(),
            );
        }

        return $response;
    }

    /**
     * @param array<string, mixed>|list<mixed> $payload
     * @param list<string> $keys
     * @return list<array<string, mixed>>
     */
    private function extractList(array $payload, array $keys): array
    {
        if (array_is_list($payload)) {
            /** @var list<array<string, mixed>> $payload */
            return array_values(array_filter($payload, 'is_array'));
        }

        foreach ($keys as $key) {
            $value = $payload[$key] ?? null;

            if (!is_array($value) || !array_is_list($value)) {
                continue;
            }

            /** @var list<array<string, mixed>> $value */
            return array_values(array_filter($value, 'is_array'));
        }

        if (isset($payload['id'])) {
            return [$payload];
        }

        return [];
    }
}
