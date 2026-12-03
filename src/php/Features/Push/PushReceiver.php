<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Features\Push;

use DateTimeImmutable;
use DateTimeZone;
use Kladero\VeraTag\Domain\Decoder\JsonDecoder;
use Kladero\VeraTag\Domain\Error\ProtocolViolation;
use Kladero\VeraTag\Domain\Value\JsonObject;
use Kladero\VeraTag\Domain\Value\PushInstruction;
use Kladero\VeraTag\Features\Admin\ResetService;
use Kladero\VeraTag\Features\Renderer\RendererCache;
use Kladero\VeraTag\Persistence\PushLogRepository;
use Kladero\VeraTag\Persistence\SettingsRepository;
use Kladero\VeraTag\Persistence\SnapshotRepository;
use Kladero\VeraTag\Settings\SecretVault;

final readonly class PushReceiver
{
    public function __construct(
        private SettingsRepository $settings,
        private SecretVault $vault,
        private SnapshotRepository $snapshots,
        private SnapshotEditor $editor,
        private PushLogRepository $log,
        private ResetService $reset,
        private RendererCache $renderers
    ) {
    }

    public function enabled(): bool
    {
        return $this->settings->load()->pushEnabled;
    }

    public function authorized(string $authorizationHeader): bool
    {
        $stored = $this->settings->load()->pushSecret;
        return $stored !== null && preg_match('/\ABearer +(\S+)\z/i', $authorizationHeader, $match) === 1
            && hash_equals($this->vault->decrypt($stored), $match[1]);
    }

    /** @return array{ok: bool, instruction: string, ref: ?string} */
    public function receive(string $body): array
    {
        $envelope = JsonDecoder::object($body, 'push instruction');
        $name = trim(JsonDecoder::requireNonEmptyString($envelope, 'instruction'));
        $data = JsonDecoder::asObject($envelope->get('data'), 'data');
        $ref = $this->reference($data);
        $applied = false;
        try {
            $this->apply($name, $data);
            $applied = true;
        } finally {
            // The history records every authenticated attempt; the failure itself propagates to the HTTP boundary.
            $this->log->record($name, $ref, $applied, $applied ? null : 'The instruction was rejected; see the response sent to vera[tag].');
        }
        return ['ok' => true, 'instruction' => $name, 'ref' => $ref];
    }

    private function apply(string $name, JsonObject $data): void
    {
        $instruction = PushInstruction::tryFrom($name);
        if ($instruction === null) {
            throw new ProtocolViolation('Unsupported push instruction: ' . $name . '.');
        }
        if ($instruction === PushInstruction::CHANNEL_DELETE) {
            $this->reset->clear();
            return;
        }
        $lock = $this->settings->acquireLifecycleLock(20);
        try {
            $snapshot = $this->snapshots->load();
            if ($snapshot === null) {
                throw new ProtocolViolation('Synchronize the channel before applying changes to it.');
            }
            $changed = $this->editor->apply($snapshot, $instruction, $data);
            // Contradictory renderer requirements are rejected before anything is written.
            $this->renderers->required($changed);
            $this->snapshots->replaceAtomically($changed, new DateTimeImmutable('now', new DateTimeZone('UTC')));
        } finally {
            $lock->release();
        }
        $this->renderers->reconcile();
    }

    private function reference(JsonObject $data): ?string
    {
        foreach (['configurationRef', 'placementRef', 'textTemplateRef', 'contentId', 'channelPublicId'] as $key) {
            $value = $data->has($key) ? $data->get($key) : null;
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }
        $content = $data->has('content') ? $data->get('content') : null;
        $id = $content instanceof JsonObject && $content->has('contentId') ? $content->get('contentId') : null;
        return is_string($id) && trim($id) !== '' ? trim($id) : null;
    }
}
