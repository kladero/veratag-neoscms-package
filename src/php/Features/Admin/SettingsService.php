<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Features\Admin;

use DateTimeImmutable;
use DateTimeZone;
use Kladero\VeraTag\Backend\BackendEndpoint;
use Kladero\VeraTag\Backend\BackendHttpClient;
use Kladero\VeraTag\Bootstrap\GeneratedBuildConfig;
use Kladero\VeraTag\Domain\Decoder\JsonDecoder;
use Kladero\VeraTag\Domain\Error\BackendFailure;
use Kladero\VeraTag\Domain\Error\ProtocolViolation;
use Kladero\VeraTag\Domain\Value\ChannelDetails;
use Kladero\VeraTag\Domain\Value\CompatibilityStatus;
use Kladero\VeraTag\Domain\Value\DisclosureLanguage;
use Kladero\VeraTag\Domain\Value\HttpMethod;
use Kladero\VeraTag\Domain\Value\JsonObject;
use Kladero\VeraTag\Domain\Value\LanguageMode;
use Kladero\VeraTag\Domain\Value\Snapshot;
use Kladero\VeraTag\Domain\Value\VisitorLanguageSettings;
use Kladero\VeraTag\Features\Push\PushConfigurationService;
use Kladero\VeraTag\Features\Synchronization\PullService;
use Kladero\VeraTag\Persistence\DatabaseRowDecoder;
use Kladero\VeraTag\Persistence\SettingsRepository;
use Kladero\VeraTag\Persistence\SnapshotRepository;
use Kladero\VeraTag\Settings\Connection;

/** The settings screen: connection, language preference and disconnecting. */
final readonly class SettingsService
{
    public function __construct(
        private SettingsRepository $settings,
        private SnapshotRepository $snapshots,
        private Connection $connection,
        private PullService $pull,
        private HostSetup $hostSetup,
        private BackendHttpClient $backend,
        private PushConfigurationService $push,
        private ResetService $reset
    ) {
    }

    /** @return array<string, mixed> */
    public function view(): array
    {
        $state = $this->settings->load();
        $channel = $this->snapshots->load()?->channelDetails;
        $result = [
            'apiKey' => $this->connection->apiKey(),
            'channelDashboardUrl' => $channel === null ? '' : rtrim(GeneratedBuildConfig::DASHBOARD_BASE_URL, '/') . $channel->paths->channelDashboardPath,
            'channelDisplayName' => $channel->displayName ?? '',
            'channelVisitorDisclosureLanguageSettings' => $this->language($channel),
            'compatibility' => $this->compatibility(),
            'hasConnectedSuccessfullyAtLeastOnce' => $state->connectedOnce,
            'hostSetup' => $this->hostSetup->status(),
            'lastPullSynchronizationStatus' => $this->pull->lastAttempt(),
            'veratagDashboardBaseUrl' => GeneratedBuildConfig::DASHBOARD_BASE_URL,
        ];
        return $result;
    }

    public function update(JsonObject $input): void
    {
        $changed = false;
        if ($input->has('apiKey')) {
            $key = trim(JsonDecoder::requireString($input, 'apiKey'));
            if ($key !== $this->connection->apiKey()) {
                $this->connection->save($key);
                $changed = true;
            }
        }
        if ($changed && $this->connection->apiKey() !== '') {
            $this->pull->run();
        }
    }

    /** @return array{preferredMode: string, fallbackLanguageBcp47: string, hasBeenSynced: bool} */
    public function updateLanguage(JsonObject $input): array
    {
        $mode = LanguageMode::tryFrom(JsonDecoder::requireString($input, 'preferredMode'));
        $fallback = DisclosureLanguage::tryFrom(JsonDecoder::requireString($input, 'fallbackLanguageBcp47'));
        $snapshot = $this->snapshots->load();
        $credential = $this->connection->credential();
        if ($mode === null || $fallback === null) {
            throw new ProtocolViolation('Unsupported language mode or fallback language.');
        }
        if ($snapshot === null || $credential === null) {
            throw new ProtocolViolation('Connect and synchronize the channel before changing its language.');
        }
        $this->backend->sendJson(HttpMethod::PUT, BackendEndpoint::LANGUAGE, new JsonObject([
            'preferredMode' => $mode->value, 'fallbackLanguageBcp47' => $fallback->value,
        ]), $credential);
        $channel = new ChannelDetails($snapshot->channelDetails->displayName, $snapshot->channelDetails->paths, new VisitorLanguageSettings($mode, $fallback), $snapshot->channelDetails->pushApiStatus);
        $this->snapshots->replaceAtomically(
            new Snapshot($channel, $snapshot->configurations, $snapshot->placements, $snapshot->textTemplates, $snapshot->pages),
            new DateTimeImmutable('now', new DateTimeZone('UTC'))
        );
        return $this->language($channel);
    }

    /** @return array{ok: bool, backendRemovalWarning: ?string} */
    public function disconnect(): array
    {
        $warning = null;
        if ($this->connection->apiKey() !== '') {
            try {
                $this->push->removeRemote();
            } catch (BackendFailure $error) {
                // The local disconnect proceeds; the administrator is told what vera[tag] did not confirm.
                $warning = $error->getMessage();
            }
        }
        $this->reset->clear();
        return ['ok' => true, 'backendRemovalWarning' => $warning];
    }

    /** @return array{preferredMode: string, fallbackLanguageBcp47: string, hasBeenSynced: bool} */
    private function language(?ChannelDetails $channel): array
    {
        return [
            'preferredMode' => $channel?->language->preferredMode->value ?? '',
            'fallbackLanguageBcp47' => $channel?->language->fallbackLanguageBcp47->value ?? '',
            'hasBeenSynced' => $channel !== null,
        ];
    }

    /**
     * Only an explicit backend status blocks the admin UI; other failures show up in the features that hit them.
     *
     * @return array{status: string, message: ?string}
     */
    private function compatibility(): array
    {
        $credential = $this->connection->credential();
        if ($credential !== null) {
            try {
                $this->backend->sendJson(HttpMethod::GET, BackendEndpoint::PUSH, null, $credential);
            } catch (BackendFailure $error) {
                if ($error->compatibility !== null) {
                    return ['status' => $error->compatibility->value, 'message' => $error->getMessage()];
                }
            }
        }
        return ['status' => CompatibilityStatus::OK->value, 'message' => null];
    }
}
