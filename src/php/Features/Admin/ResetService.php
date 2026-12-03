<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Features\Admin;

use Kladero\VeraTag\Features\Renderer\RendererCache;
use Kladero\VeraTag\Persistence\PushLogRepository;
use Kladero\VeraTag\Persistence\SettingsRepository;
use Kladero\VeraTag\Persistence\SnapshotRepository;

/** Removes everything the connection created on this site. */
final readonly class ResetService
{
    public function __construct(
        private SettingsRepository $settings,
        private SnapshotRepository $snapshots,
        private PushLogRepository $log,
        private RendererCache $renderers
    ) {
    }

    public function clear(): void
    {
        $lock = $this->settings->acquireLifecycleLock(20);
        try {
            $this->renderers->clear();
            $this->snapshots->reset();
            $this->log->clear();
            $this->settings->clearForReset();
        } finally {
            $lock->release();
        }
    }
}
