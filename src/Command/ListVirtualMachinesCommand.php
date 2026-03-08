<?php

declare(strict_types=1);

namespace HyperstackClient\Command;

use HyperstackClient\Application;
use HyperstackClient\Console\ArgvInput;
use HyperstackClient\Console\Output;
use HyperstackClient\Console\TableRenderer;
use HyperstackClient\Hyperstack\HyperstackClient;
use HyperstackClient\Support\Json;

final class ListVirtualMachinesCommand implements CommandInterface
{
    public function __construct(
        private readonly HyperstackClient $client,
    ) {
    }

    public function name(): string
    {
        return 'vms:list';
    }

    public function description(): string
    {
        return 'List existing Hyperstack virtual machines.';
    }

    public function execute(ArgvInput $input, Output $output, Application $application): int
    {
        if ($input->hasFlag('help')) {
            $this->renderHelp($output);

            return 0;
        }

        $virtualMachines = $this->filterVirtualMachines(
            $this->client->listVirtualMachines(),
            $input->option('status'),
            $input->option('name'),
            $input->option('environment-name'),
        );

        if ($input->hasFlag('json')) {
            $output->writeln(Json::encode($virtualMachines));

            return 0;
        }

        $rows = [];

        foreach ($virtualMachines as $virtualMachine) {
            $rows[] = [
                $this->value($virtualMachine, 'id'),
                $this->value($virtualMachine, 'name'),
                $this->value($virtualMachine, 'status'),
                $this->value($virtualMachine, 'environment.name', 'environment_name'),
                $this->value($virtualMachine, 'flavor.name', 'flavor_name'),
                $this->value($virtualMachine, 'floating_ip', 'public_ip'),
                $this->value($virtualMachine, 'image.name', 'image_name', 'os'),
            ];
        }

        $output->writeln(
            TableRenderer::render(
                ['ID', 'Name', 'Status', 'Environment', 'Flavor', 'Public IP', 'Image'],
                $rows,
            ),
        );

        return 0;
    }

    private function renderHelp(Output $output): void
    {
        $output->writeln('List virtual machines');
        $output->writeln('');
        $output->writeln('Usage:');
        $output->writeln('  bin/hyperstack-client vms:list [options]');
        $output->writeln('');
        $output->writeln('Options:');
        $output->writeln('  --status=STATUS              Filter by status such as ACTIVE or SHUTOFF.');
        $output->writeln('  --name=NAME                  Filter by VM name.');
        $output->writeln('  --environment-name=NAME      Filter by Hyperstack environment name.');
        $output->writeln('  --json                       Print raw JSON.');
    }

    /**
     * @param list<array<string, mixed>> $virtualMachines
     * @return list<array<string, mixed>>
     */
    private function filterVirtualMachines(
        array $virtualMachines,
        ?string $status,
        ?string $name,
        ?string $environmentName,
    ): array {
        return array_values(
            array_filter(
                $virtualMachines,
                function (array $virtualMachine) use ($status, $name, $environmentName): bool {
                    if ($status !== null && !str_contains(strtoupper($this->value($virtualMachine, 'status')), strtoupper($status))) {
                        return false;
                    }

                    if ($name !== null && !str_contains(strtolower($this->value($virtualMachine, 'name')), strtolower($name))) {
                        return false;
                    }

                    if (
                        $environmentName !== null
                        && !str_contains(
                            strtolower($this->value($virtualMachine, 'environment.name', 'environment_name')),
                            strtolower($environmentName),
                        )
                    ) {
                        return false;
                    }

                    return true;
                },
            ),
        );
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
