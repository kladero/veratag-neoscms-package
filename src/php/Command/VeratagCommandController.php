<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Command;

use Kladero\VeraTag\Features\Synchronization\Scheduler;
use Neos\Flow\Cli\CommandController;

class VeratagCommandController extends CommandController
{
    public function __construct(protected readonly Scheduler $scheduler)
    {
        parent::__construct();
    }

    /**
     * Run the vera[tag] work that is due. Schedule this every minute.
     */
    public function syncCommand(): void
    {
        $this->outputLine('vera[tag]: %s', [$this->scheduler->tick()]);
    }
}
