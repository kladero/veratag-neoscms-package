<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Features\Synchronization;

use Kladero\VeraTag\Features\Renderer\RendererCache;
use Kladero\VeraTag\Persistence\SettingsRepository;
use Kladero\VeraTag\Settings\Connection;

/** The work of the command that runs every minute. */
final readonly class Scheduler
{
    public function __construct(
        private SettingsRepository $settings,
        private Connection $connection,
        private PullService $pull,
        private RendererCache $renderers
    ) {
    }

    public function tick(): string
    {
        // Recorded on every run, also before a channel is connected: the setup list shows that the job runs.
        $this->settings->update(['heartbeat_at' => gmdate('Y-m-d H:i:s')]);
        if ($this->connection->apiKey() === '') {
            return 'skipped: no API key';
        }
        $next = $this->settings->load()->nextPullAt;
        if ($next === null || $next <= gmdate('Y-m-d H:i:s')) {
            return $this->pull->run() ? 'pulled' : 'pull failed, see the Synchronization page';
        }
        $this->renderers->reconcile();
        return 'not due';
    }
}
