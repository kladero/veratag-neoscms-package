<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Features\Push;

use Kladero\VeraTag\Backend\BackendEndpoint;
use Kladero\VeraTag\Backend\BackendHttpClient;
use Kladero\VeraTag\Backend\BearerCredential;
use Kladero\VeraTag\Domain\Decoder\JsonDecoder;
use Kladero\VeraTag\Domain\Error\BackendFailure;
use Kladero\VeraTag\Domain\Error\ProtocolViolation;
use Kladero\VeraTag\Domain\Value\HttpMethod;
use Kladero\VeraTag\Domain\Value\JsonObject;
use Kladero\VeraTag\Persistence\PushLogRepository;
use Kladero\VeraTag\Persistence\SettingsRepository;
use Kladero\VeraTag\Settings\Connection;
use Kladero\VeraTag\Settings\SecretVault;

final readonly class PushConfigurationService
{
    private const PATH = '/veratag/v1/push-api/receive';

    public function __construct(
        private BackendHttpClient $backend,
        private SettingsRepository $settings,
        private Connection $connection,
        private SecretVault $vault,
        private PushLogRepository $log
    ) {
    }

    /** @return array<string, bool|string|null> */
    public function status(string $origin): array
    {
        $credential = $this->connection->credential();
        if ($credential === null) {
            return $this->project(null, $origin);
        }
        return $this->project($this->backend->sendJson(HttpMethod::GET, BackendEndpoint::PUSH, null, $credential), $origin);
    }

    /** @return array<string, bool|string|null> */
    public function configure(string $origin): array
    {
        $secret = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $response = $this->backend->sendJson(HttpMethod::PUT, BackendEndpoint::PUSH, new JsonObject(['endpointUrl' => $origin . self::PATH, 'secret' => $secret]), $this->required());
        if (!JsonDecoder::requireBoolean($response, 'configured')) {
            throw new BackendFailure('vera[tag] did not confirm the push configuration.');
        }
        $this->settings->update([
            'push_secret' => $this->vault->encrypt($secret), 'push_endpoint' => $origin . self::PATH,
            'push_enabled' => JsonDecoder::requireBoolean($response, 'enabled') ? 1 : 0,
        ]);
        return $this->project($response, $origin);
    }

    /** @return array<string, bool|string|null> */
    public function setEnabled(bool $enabled, string $origin): array
    {
        if ($this->settings->load()->pushSecret === null) {
            throw new ProtocolViolation('Configure push synchronization before enabling it.');
        }
        $response = $this->backend->sendJson(HttpMethod::PATCH, BackendEndpoint::PUSH_ENABLED, new JsonObject(['enabled' => $enabled]), $this->required());
        if (JsonDecoder::requireBoolean($response, 'enabled') !== $enabled) {
            throw new BackendFailure('vera[tag] did not confirm the requested push state.');
        }
        $this->settings->update(['push_enabled' => $enabled ? 1 : 0]);
        return $this->project($response, $origin);
    }

    /** @return array<string, bool|string|null> */
    public function remove(string $origin): array
    {
        $this->removeRemote();
        $this->settings->update(['push_secret' => null, 'push_endpoint' => null, 'push_enabled' => 0]);
        return $this->project(null, $origin);
    }

    public function removeRemote(): void
    {
        $this->backend->sendJson(HttpMethod::DELETE, BackendEndpoint::PUSH, null, $this->required());
    }

    private function required(): BearerCredential
    {
        $credential = $this->connection->credential();
        if ($credential === null) {
            throw new ProtocolViolation('A connection key is required for push synchronization.');
        }
        return $credential;
    }

    /** @return array<string, bool|string|null> */
    private function project(?JsonObject $response, string $origin): array
    {
        $attempt = $this->log->latest();
        $success = $this->log->latest(true);
        $flag = static fn (string $key): bool => $response !== null && JsonDecoder::requireBoolean($response, $key);
        $text = static fn (string $key): ?string => $response === null || !$response->has($key) ? null : JsonDecoder::nullableString($response, $key);
        return [
            'configured' => $flag('configured'), 'enabled' => $flag('enabled'), 'endpointUrl' => $text('endpointUrl'),
            'hasCredential' => $this->settings->load()->pushSecret !== null, 'secretStub' => $text('secretStub'),
            'lastPushAttemptAt' => $attempt['receivedAt'] ?? null,
            'lastPushAttemptStatus' => $attempt === null ? null : ($attempt['appliedSuccessfully'] ? 'SUCCESS' : 'FAILURE'),
            'lastPushAttemptStatusMessage' => $attempt['errorMessage'] ?? null,
            'lastSuccessfulPushAt' => $success['receivedAt'] ?? null,
            'lastSuccessfulPushMessage' => $success === null ? null : 'Push synchronization succeeded.',
            'receivingUrl' => $origin . self::PATH,
        ];
    }
}
