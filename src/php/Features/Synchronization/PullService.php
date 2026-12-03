<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Features\Synchronization;

use DateTimeImmutable;
use DateTimeZone;
use Kladero\VeraTag\Backend\BackendEndpoint;
use Kladero\VeraTag\Backend\BackendHttpClient;
use Kladero\VeraTag\Domain\Decoder\SnapshotDecoder;
use Kladero\VeraTag\Domain\Error\BackendFailure;
use Kladero\VeraTag\Domain\Error\ProtocolViolation;
use Kladero\VeraTag\Domain\Value\HttpMethod;
use Kladero\VeraTag\Domain\Value\SynchronizationStatusSource;
use Kladero\VeraTag\Features\Renderer\RendererCache;
use Kladero\VeraTag\Persistence\DatabaseRowDecoder;
use Kladero\VeraTag\Persistence\SettingsRepository;
use Kladero\VeraTag\Persistence\SnapshotRepository;
use Kladero\VeraTag\Settings\Connection;

final readonly class PullService
{
    public const INTERVAL_SECONDS = 2700;

    public function __construct(
        private BackendHttpClient $backend,
        private SnapshotDecoder $decoder,
        private SnapshotRepository $snapshots,
        private SettingsRepository $settings,
        private Connection $connection,
        private RendererCache $renderers
    ) {
    }

    /** Fetches the channel snapshot. A backend or data failure is recorded as the pull status, keeping the old data. */
    public function run(): bool
    {
        $credential = $this->connection->credential();
        if ($credential === null) {
            throw new ProtocolViolation('Configure a pull synchronization API key first.');
        }
        $lock = $this->settings->acquireLifecycleLock(20);
        try {
            $this->settings->update(['next_pull_at' => gmdate('Y-m-d H:i:s', time() + self::INTERVAL_SECONDS)]);
            try {
                $snapshot = $this->decoder->decodeObject($this->backend->sendJson(HttpMethod::GET, BackendEndpoint::PULL, null, $credential));
            } catch (BackendFailure $error) {
                $source = $error->getCode() > 0 ? SynchronizationStatusSource::REMOTE_BACKEND_RESPONSE : SynchronizationStatusSource::REMOTE_HTTP_PROTOCOL;
                $this->record(false, $error->getCode(), $error->getMessage(), null, $source);
                return false;
            } catch (ProtocolViolation $error) {
                $this->record(false, 200, $error->getMessage(), null, SynchronizationStatusSource::LOCAL_PLUGIN);
                return false;
            }
            $this->snapshots->replaceAtomically($snapshot, new DateTimeImmutable('now', new DateTimeZone('UTC')));
            $this->record(true, 200, 'Pull synchronization completed successfully.', $snapshot->contentCount(), SynchronizationStatusSource::REMOTE_BACKEND_RESPONSE);
        } finally {
            $lock->release();
        }
        $this->renderers->reconcile();
        return true;
    }

    /** @return array<string, int|bool|string|null> */
    public function lastAttempt(): array
    {
        $stored = $this->settings->load()->pullStatus;
        if ($stored === null) {
            return ['httpResponseCode' => 0, 'httpStatusText' => '', 'message' => '', 'ok' => false, 'receivedDisclosureEntryCount' => null,
                'statusSource' => SynchronizationStatusSource::LOCAL_PLUGIN->value, 'updated_at' => ''];
        }
        $status = DatabaseRowDecoder::json(['pull_status' => $stored], 'pull_status');
        if (!$status instanceof \stdClass) {
            throw new ProtocolViolation('Invalid stored pull status.');
        }
        $result = [];
        foreach (get_object_vars($status) as $key => $value) {
            if ($value !== null && !is_int($value) && !is_bool($value) && !is_string($value)) {
                throw new ProtocolViolation('Invalid stored pull status.');
            }
            $result[$key] = $value;
        }
        return $result;
    }

    /** @return array<string, mixed> */
    public function summary(): array
    {
        $batch = $this->snapshots->latestBatch();
        $next = $this->settings->load()->nextPullAt;
        return [
            'entryCount' => $batch['contentCount'] ?? null,
            'lastPullSynchronizationStatus' => $this->lastAttempt(),
            'nextPullSynchronizationAt' => $next === null || $this->connection->apiKey() === '' ? null : DatabaseRowDecoder::utc($next),
            'storedContentCount' => $batch['contentCount'] ?? 0,
            'storedContentSynchronizedAt' => $batch['fetchedAt'] ?? null,
        ];
    }

    private function record(bool $ok, int $code, string $message, ?int $count, SynchronizationStatusSource $source): void
    {
        $this->settings->update(['pull_status' => json_encode([
            'httpResponseCode' => $code, 'httpStatusText' => $ok ? 'OK' : '', 'message' => $message, 'ok' => $ok,
            'receivedDisclosureEntryCount' => $count, 'statusSource' => $source->value, 'updated_at' => gmdate('c'),
        ], JSON_THROW_ON_ERROR)]);
    }
}
