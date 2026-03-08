<?php

declare(strict_types=1);

use HyperstackClient\Hyperstack\CreateVirtualMachineRequest;

return [
    'CreateVirtualMachineRequest::fromArray normalizes Hyperstack payload fields' => static function (): void {
        $request = CreateVirtualMachineRequest::fromArray([
            'name' => 'trainer',
            'environment_name' => 'prod-gpu',
            'flavor_name' => 'n3-A100x1',
            'key_name' => 'primary-key',
            'image_name' => 'Ubuntu Server 22.04 LTS R535 CUDA 12.2',
            'count' => '2',
            'assign_floating_ip' => true,
            'create_bootable_volume' => false,
            'user_data' => "#cloud-config\nhostname: trainer\n",
            'security_rules' => [
                [
                    'direction' => 'ingress',
                    'protocol' => 'tcp',
                    'port_range_min' => 22,
                    'port_range_max' => 22,
                ],
                'ignore-me',
            ],
        ]);

        test_assert_same('trainer', $request->name);
        test_assert_same('prod-gpu', $request->environmentName);
        test_assert_same('n3-A100x1', $request->flavorName);
        test_assert_same('primary-key', $request->keyName);
        test_assert_same('Ubuntu Server 22.04 LTS R535 CUDA 12.2', $request->imageName);
        test_assert_null($request->volumeName);
        test_assert_same(2, $request->count);
        test_assert_true($request->assignFloatingIp);
        test_assert_false($request->createBootableVolume);
        test_assert_contains('hostname: trainer', (string) $request->userData);
        test_assert_same(1, count($request->securityRules));
    },
    'CreateVirtualMachineRequest::toArray emits Hyperstack API field names' => static function (): void {
        $request = new CreateVirtualMachineRequest(
            name: 'trainer',
            environmentName: 'prod-gpu',
            flavorName: 'n3-A100x1',
            keyName: 'primary-key',
            imageName: 'Ubuntu Server 22.04 LTS R535 CUDA 12.2',
            count: 2,
            assignFloatingIp: true,
            createBootableVolume: true,
            userData: "#cloud-config\nhostname: trainer\n",
            securityRules: [
                [
                    'direction' => 'ingress',
                    'protocol' => 'tcp',
                    'port_range_min' => 22,
                    'port_range_max' => 22,
                ],
            ],
        );

        test_assert_same([
            'name' => 'trainer',
            'environment_name' => 'prod-gpu',
            'flavor_name' => 'n3-A100x1',
            'key_name' => 'primary-key',
            'count' => 2,
            'assign_floating_ip' => true,
            'create_bootable_volume' => true,
            'image_name' => 'Ubuntu Server 22.04 LTS R535 CUDA 12.2',
            'user_data' => "#cloud-config\nhostname: trainer\n",
            'security_rules' => [
                [
                    'direction' => 'ingress',
                    'protocol' => 'tcp',
                    'port_range_min' => 22,
                    'port_range_max' => 22,
                ],
            ],
        ], $request->toArray());
    },
    'CreateVirtualMachineRequest::toArray supports bootable-volume based creation' => static function (): void {
        $request = new CreateVirtualMachineRequest(
            name: 'from-volume',
            environmentName: 'prod-gpu',
            flavorName: 'n3-A100x1',
            keyName: 'primary-key',
            volumeName: 'boot-volume-1',
        );

        test_assert_same([
            'name' => 'from-volume',
            'environment_name' => 'prod-gpu',
            'flavor_name' => 'n3-A100x1',
            'key_name' => 'primary-key',
            'count' => 1,
            'assign_floating_ip' => false,
            'create_bootable_volume' => false,
            'volume_name' => 'boot-volume-1',
        ], $request->toArray());
    },
];
