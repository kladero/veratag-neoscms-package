<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Controller;

use Kladero\VeraTag\Domain\Decoder\JsonDecoder;
use Kladero\VeraTag\Domain\Value\JsonObject;
use Kladero\VeraTag\Features\Admin\ContentOverview;
use Kladero\VeraTag\Features\Admin\HostSetup;
use Kladero\VeraTag\Features\Admin\Pagination;
use Kladero\VeraTag\Features\Admin\SettingsService;
use Kladero\VeraTag\Features\Admin\SnapshotView;
use Kladero\VeraTag\Features\Push\PushConfigurationService;
use Kladero\VeraTag\Features\Renderer\RendererCache;
use Kladero\VeraTag\Features\Synchronization\PullService;
use Kladero\VeraTag\Features\Verification\VerificationService;
use Kladero\VeraTag\Persistence\PushLogRepository;

/**
 * The API of the admin UI. Neos authenticates the backend user, checks the administrator privilege and the CSRF token
 * before any action runs. Not final: Flow's privilege check wraps these methods.
 */
class AdminApiController extends JsonResponses
{
    public function __construct(
        protected readonly SettingsService $settingsService,
        protected readonly HostSetup $hostSetup,
        protected readonly VerificationService $verification,
        protected readonly PullService $pull,
        protected readonly SnapshotView $snapshotView,
        protected readonly ContentOverview $overview,
        protected readonly RendererCache $renderers,
        protected readonly PushConfigurationService $push,
        protected readonly PushLogRepository $pushLog
    ) {
    }

    public function settingsAction(): string
    {
        return $this->respond(fn (): array => $this->settingsService->view());
    }

    public function updateSettingsAction(): string
    {
        return $this->respond(function (): array {
            $this->settingsService->update($this->body());
            return $this->settingsService->view();
        });
    }

    public function languageAction(): string
    {
        return $this->respond(fn (): array => $this->settingsService->updateLanguage($this->body()));
    }

    public function hostSetupAction(): string
    {
        return $this->respond(fn (): array => $this->hostSetup->status());
    }

    public function verificationAction(): string
    {
        return $this->respond(fn (): array => $this->verificationState());
    }

    public function configureVerificationAction(): string
    {
        return $this->respond(function (): array {
            $this->verification->configure(JsonDecoder::requireString($this->body(), 'verificationFileToken'));
            return $this->verificationState();
        });
    }

    public function removeVerificationAction(): string
    {
        return $this->respond(function (): array {
            $this->verification->remove();
            return $this->verificationState();
        });
    }

    public function pullStatusAction(): string
    {
        return $this->respond(fn (): array => $this->pull->summary());
    }

    public function runPullAction(): string
    {
        $failed = false;
        $result = $this->respond(function () use (&$failed): array {
            $ok = $this->pull->run();
            $failed = !$ok;
            $summary = $this->pull->summary();
            $status = $this->pull->lastAttempt();
            return $summary + ['ok' => $ok, 'message' => $status['message'], 'batchId' => null];
        });
        if ($failed) {
            // The UI treats a failed pull as an error response that still carries the status.
            $this->response->setStatusCode(500);
        }
        return $result;
    }

    public function rawDisclosuresAction(): string
    {
        return $this->respond(fn (): array => $this->snapshotView->raw());
    }

    public function contentAction(): string
    {
        return $this->respond(fn (): array => $this->overview->page($this->query()));
    }

    public function contentPageUrlsAction(): string
    {
        return $this->respond(fn (): array => $this->overview->pageUrls());
    }

    public function rendererStatusAction(): string
    {
        return $this->respond(fn (): array => $this->renderers->status());
    }

    public function syncRenderersAction(): string
    {
        return $this->respond(function (): array {
            $this->renderers->reconcile();
            return $this->renderers->status();
        });
    }

    public function pushStatusAction(): string
    {
        return $this->respond(fn (): array => $this->push->status($this->origin()));
    }

    public function configurePushAction(): string
    {
        return $this->respond(fn (): array => $this->push->configure($this->origin()));
    }

    public function enablePushAction(): string
    {
        return $this->respond(fn (): array => $this->push->setEnabled(JsonDecoder::requireBoolean($this->body(), 'enabled'), $this->origin()));
    }

    public function removePushAction(): string
    {
        return $this->respond(fn (): array => $this->push->remove($this->origin()));
    }

    public function pushHistoryAction(): string
    {
        return $this->respond(function (): array {
            $query = $this->query();
            $page = $this->number($query['pageNumber'] ?? '1', 1000000);
            $size = $this->number($query['pageSize'] ?? '5', 200);
            return Pagination::of($this->pushLog->page(($page - 1) * $size, $size), $this->pushLog->count(), $page, $size);
        });
    }

    public function disconnectAction(): string
    {
        return $this->respond(fn (): array => $this->settingsService->disconnect());
    }

    protected function body(): JsonObject
    {
        return JsonDecoder::object((string) $this->request->getHttpRequest()->getBody(), 'request body');
    }

    /** @return array<array-key, mixed> */
    protected function query(): array
    {
        return $this->request->getHttpRequest()->getQueryParams();
    }

    protected function origin(): string
    {
        $uri = $this->request->getHttpRequest()->getUri();
        return $uri->getScheme() . '://' . $uri->getAuthority();
    }

    protected function number(mixed $value, int $maximum): int
    {
        if (!is_string($value) || preg_match('/\A[1-9][0-9]{0,8}\z/', $value) !== 1 || (int) $value > $maximum) {
            throw new \Kladero\VeraTag\Domain\Error\ProtocolViolation('Invalid pagination parameter.');
        }
        return (int) $value;
    }

    /** @return array{verificationFile: array{exists: bool, token: string, url: string}} */
    protected function verificationState(): array
    {
        $state = $this->verification->state();
        return ['verificationFile' => ['exists' => $state->exists, 'token' => $state->token, 'url' => $state->url === '' ? '' : $this->origin() . $state->url]];
    }
}
