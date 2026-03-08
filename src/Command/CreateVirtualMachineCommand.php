<?php

declare(strict_types=1);

namespace HyperstackClient\Command;

use HyperstackClient\Application;
use HyperstackClient\Console\ArgvInput;
use HyperstackClient\Console\Output;
use HyperstackClient\Console\TableRenderer;
use HyperstackClient\Exception\CliException;
use HyperstackClient\Hyperstack\CreateVirtualMachineRequest;
use HyperstackClient\Hyperstack\HyperstackClient;
use HyperstackClient\Support\Json;

final class CreateVirtualMachineCommand implements CommandInterface
{
    public function __construct(
        private readonly HyperstackClient $client,
    ) {
    }

    public function name(): string
    {
        return 'vms:create';
    }

    public function description(): string
    {
        return 'Create one or more Hyperstack virtual machines.';
    }

    public function execute(ArgvInput $input, Output $output, Application $application): int
    {
        if ($input->hasFlag('help')) {
            $this->renderHelp($output);

            return 0;
        }

        $request = $this->createRequest($input);
        $virtualMachines = $this->client->createVirtualMachines($request);

        if ($input->hasFlag('json')) {
            $output->writeln(Json::encode($virtualMachines));

            return 0;
        }

        if (count($virtualMachines) <= 1) {
            $virtualMachine = $virtualMachines[0] ?? [];

            $output->writeln('Virtual machine scheduled successfully.');
            $output->writeln(sprintf('ID: %s', $this->value($virtualMachine, 'id')));
            $output->writeln(sprintf('Name: %s', $this->value($virtualMachine, 'name')));
            $output->writeln(sprintf('Status: %s', $this->value($virtualMachine, 'status')));
            $output->writeln(sprintf('Flavor: %s', $this->value($virtualMachine, 'flavor.name', 'flavor_name')));
            $output->writeln(sprintf('Image: %s', $this->value($virtualMachine, 'image.name', 'image_name', 'os')));

            return 0;
        }

        $rows = [];

        foreach ($virtualMachines as $virtualMachine) {
            $rows[] = [
                $this->value($virtualMachine, 'id'),
                $this->value($virtualMachine, 'name'),
                $this->value($virtualMachine, 'status'),
                $this->value($virtualMachine, 'flavor.name', 'flavor_name'),
                $this->value($virtualMachine, 'image.name', 'image_name', 'os'),
            ];
        }

        $output->writeln(
            TableRenderer::render(
                ['ID', 'Name', 'Status', 'Flavor', 'Image'],
                $rows,
            ),
        );

        return 0;
    }

    private function createRequest(ArgvInput $input): CreateVirtualMachineRequest
    {
        $payloadPath = $input->option('payload');

        if ($payloadPath !== null) {
            if (!is_file($payloadPath)) {
                throw new CliException(sprintf('Payload file "%s" does not exist.', $payloadPath));
            }

            $contents = file_get_contents($payloadPath);

            if ($contents === false) {
                throw new CliException(sprintf('Failed to read payload file "%s".', $payloadPath));
            }

            /** @var array<string, mixed> $payload */
            $payload = Json::decode($contents);
            $request = CreateVirtualMachineRequest::fromArray($payload);

            $this->assertRequestIsValid($request);

            return $request;
        }

        $request = new CreateVirtualMachineRequest(
            name: (string) $input->option('name', ''),
            environmentName: (string) $input->option('environment-name', ''),
            flavorName: (string) $input->option('flavor-name', ''),
            keyName: (string) $input->option('key-name', ''),
            imageName: $input->option('image-name'),
            volumeName: $input->option('volume-name'),
            count: $input->intOption('count', 1),
            assignFloatingIp: $input->hasFlag('assign-floating-ip'),
            createBootableVolume: $input->hasFlag('create-bootable-volume'),
            userData: $this->userData($input),
        );

        $this->assertRequestIsValid($request);

        return $request;
    }

    private function assertRequestIsValid(CreateVirtualMachineRequest $request): void
    {
        if (
            $request->name === ''
            || $request->environmentName === ''
            || $request->flavorName === ''
            || $request->keyName === ''
        ) {
            throw new CliException(
                'Either provide --payload=/path/to/file.json or set --name, --environment-name, --flavor-name, and --key-name.',
            );
        }

        if ($request->imageName === null && $request->volumeName === null) {
            throw new CliException('Set either --image-name or --volume-name, or include one of them in the payload.');
        }

        if ($request->count < 1) {
            throw new CliException('Option --count must be greater than zero.');
        }
    }

    private function userData(ArgvInput $input): ?string
    {
        $inline = $input->option('user-data');
        $path = $input->option('user-data-file');

        if ($inline !== null && $path !== null) {
            throw new CliException('Use either --user-data or --user-data-file, not both.');
        }

        if ($path === null) {
            return $inline;
        }

        if (!is_file($path)) {
            throw new CliException(sprintf('User-data file "%s" does not exist.', $path));
        }

        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new CliException(sprintf('Failed to read user-data file "%s".', $path));
        }

        return $contents;
    }

    private function renderHelp(Output $output): void
    {
        $output->writeln('Create one or more virtual machines');
        $output->writeln('');
        $output->writeln('Usage:');
        $output->writeln('  bin/hyperstack-client vms:create --payload=examples/create-vm.json');
        $output->writeln('  bin/hyperstack-client vms:create --name=my-vm --environment-name=my-env --flavor-name=n3-A100x1 --image-name="Ubuntu Server 22.04 LTS R535 CUDA 12.2" --key-name=my-key [options]');
        $output->writeln('');
        $output->writeln('Options:');
        $output->writeln('  --payload=FILE               Load the full Hyperstack payload from a JSON file.');
        $output->writeln('  --name=NAME                  Virtual machine name.');
        $output->writeln('  --environment-name=NAME      Hyperstack environment name.');
        $output->writeln('  --flavor-name=NAME           Flavor name, for example n3-A100x1.');
        $output->writeln('  --image-name=NAME            Image name to deploy.');
        $output->writeln('  --volume-name=NAME           Existing bootable volume to deploy from.');
        $output->writeln('  --key-name=NAME              SSH keypair name.');
        $output->writeln('  --count=COUNT                Number of virtual machines to create. Default: 1.');
        $output->writeln('  --assign-floating-ip         Attach a floating/public IP during creation.');
        $output->writeln('  --create-bootable-volume     Request a bootable volume for the new VM.');
        $output->writeln('  --user-data=TEXT             Cloud-init or startup user data.');
        $output->writeln('  --user-data-file=FILE        Read user data from a file.');
        $output->writeln('  --json                       Print the created VM records as JSON.');
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function value(array $payload, string ...$paths): string
    {
        foreach ($paths as $path) {
            $value = $this->pathValue($payload, $path);

            if ($value !== null) {
                return is_scalar($value) ? (string) $value : Json::encode($value);
            }
        }

        return '';
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function pathValue(array $payload, string $path): mixed
    {
        $value = $payload;

        foreach (explode('.', $path) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return null;
            }

            $value = $value[$segment];
        }

        return $value;
    }
}
