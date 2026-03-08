<?php

declare(strict_types=1);

namespace HyperstackClient\Command;

use HyperstackClient\Application;
use HyperstackClient\Console\ArgvInput;
use HyperstackClient\Console\Output;
use HyperstackClient\Exception\CliException;
use HyperstackClient\Hyperstack\HyperstackClient;

final class DeleteVirtualMachineCommand implements CommandInterface
{
    public function __construct(
        private readonly HyperstackClient $client,
    ) {
    }

    public function name(): string
    {
        return 'vms:delete';
    }

    public function description(): string
    {
        return 'Delete an existing Hyperstack virtual machine by ID.';
    }

    public function execute(ArgvInput $input, Output $output, Application $application): int
    {
        if ($input->hasFlag('help')) {
            $output->writeln('Usage: bin/hyperstack-client vms:delete --id=<vm-id>');

            return 0;
        }

        $virtualMachineId = $input->option('id');

        if ($virtualMachineId === null) {
            throw new CliException('Missing required option --id.');
        }

        $this->client->deleteVirtualMachine($virtualMachineId);
        $output->writeln(sprintf('Deleted virtual machine %s.', $virtualMachineId));

        return 0;
    }
}
