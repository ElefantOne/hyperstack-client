<?php

declare(strict_types=1);

namespace HyperstackClient\Hyperstack;

final class CreateVirtualMachineRequest
{
    /**
     * @param list<array<string, mixed>> $securityRules
     */
    public function __construct(
        public readonly string $name,
        public readonly string $environmentName,
        public readonly string $flavorName,
        public readonly string $keyName,
        public readonly ?string $imageName = null,
        public readonly ?string $volumeName = null,
        public readonly int $count = 1,
        public readonly bool $assignFloatingIp = false,
        public readonly bool $createBootableVolume = false,
        public readonly ?string $userData = null,
        public readonly array $securityRules = [],
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        return new self(
            name: self::stringValue($payload, ['name']),
            environmentName: self::stringValue($payload, ['environment_name', 'environmentName']),
            flavorName: self::stringValue($payload, ['flavor_name', 'flavorName']),
            keyName: self::stringValue($payload, ['key_name', 'keyName']),
            imageName: self::nullableStringValue($payload, ['image_name', 'imageName']),
            volumeName: self::nullableStringValue($payload, ['volume_name', 'volumeName']),
            count: (int) ($payload['count'] ?? 1),
            assignFloatingIp: self::boolValue($payload, ['assign_floating_ip', 'assignFloatingIp'], false),
            createBootableVolume: self::boolValue($payload, ['create_bootable_volume', 'createBootableVolume'], false),
            userData: self::nullableStringValue($payload, ['user_data', 'userData']),
            securityRules: self::securityRules($payload['security_rules'] ?? $payload['securityRules'] ?? []),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $payload = [
            'name' => $this->name,
            'environment_name' => $this->environmentName,
            'flavor_name' => $this->flavorName,
            'key_name' => $this->keyName,
            'count' => $this->count,
            'assign_floating_ip' => $this->assignFloatingIp,
            'create_bootable_volume' => $this->createBootableVolume,
        ];

        if ($this->imageName !== null) {
            $payload['image_name'] = $this->imageName;
        }

        if ($this->volumeName !== null) {
            $payload['volume_name'] = $this->volumeName;
        }

        if ($this->userData !== null) {
            $payload['user_data'] = $this->userData;
        }

        if ($this->securityRules !== []) {
            $payload['security_rules'] = $this->securityRules;
        }

        return $payload;
    }

    /**
     * @param array<string, mixed> $payload
     * @param list<string> $keys
     */
    private static function stringValue(array $payload, array $keys): string
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $payload)) {
                return (string) $payload[$key];
            }
        }

        return '';
    }

    /**
     * @param array<string, mixed> $payload
     * @param list<string> $keys
     */
    private static function nullableStringValue(array $payload, array $keys): ?string
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $payload) && $payload[$key] !== null && $payload[$key] !== '') {
                return (string) $payload[$key];
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $payload
     * @param list<string> $keys
     */
    private static function boolValue(array $payload, array $keys, bool $default): bool
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $payload)) {
                return (bool) $payload[$key];
            }
        }

        return $default;
    }

    /**
     * @param mixed $value
     * @return list<array<string, mixed>>
     */
    private static function securityRules(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        return array_values(array_filter($value, 'is_array'));
    }
}
