<?php

declare(strict_types=1);

namespace HyperstackClient\Command;

use HyperstackClient\Application;
use HyperstackClient\Console\ArgvInput;
use HyperstackClient\Console\Output;
use HyperstackClient\Console\TableRenderer;
use HyperstackClient\Hyperstack\HyperstackClient;
use HyperstackClient\Support\Json;

final class ListFlavorsCommand implements CommandInterface
{
    public function __construct(
        private readonly HyperstackClient $client,
    ) {
    }

    public function name(): string
    {
        return 'flavors:list';
    }

    public function description(): string
    {
        return 'List available Hyperstack flavors.';
    }

    public function execute(ArgvInput $input, Output $output, Application $application): int
    {
        if ($input->hasFlag('help')) {
            $output->writeln('Usage: bin/hyperstack-client flavors:list [--name=n3-A100x1] [--gpu=A100] [--json]');

            return 0;
        }

        $flavors = $this->filterFlavors(
            $this->client->listFlavors(),
            $input->option('name'),
            $input->option('gpu'),
        );

        if ($input->hasFlag('json')) {
            $output->writeln(Json::encode($flavors));

            return 0;
        }

        $rows = [];

        foreach ($flavors as $flavor) {
            $rows[] = [
                $this->value($flavor, 'name'),
                $this->value($flavor, 'cpu'),
                $this->value($flavor, 'ram'),
                $this->value($flavor, 'disk'),
                $this->value($flavor, 'gpu', 'gpu_name'),
                $this->value($flavor, 'gpu_count'),
            ];
        }

        $output->writeln(
            TableRenderer::render(
                ['Name', 'CPU', 'RAM', 'Disk', 'GPU', 'GPUs'],
                $rows,
            ),
        );

        return 0;
    }

    /**
     * @param list<array<string, mixed>> $flavors
     * @return list<array<string, mixed>>
     */
    private function filterFlavors(array $flavors, ?string $name, ?string $gpu): array
    {
        return array_values(
            array_filter(
                $flavors,
                function (array $flavor) use ($name, $gpu): bool {
                    if ($name !== null && !str_contains(strtolower($this->value($flavor, 'name')), strtolower($name))) {
                        return false;
                    }

                    if (
                        $gpu !== null
                        && !str_contains(strtolower($this->value($flavor, 'gpu', 'gpu_name')), strtolower($gpu))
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
            if (array_key_exists($path, $payload) && is_scalar($payload[$path])) {
                return (string) $payload[$path];
            }
        }

        return '';
    }
}
