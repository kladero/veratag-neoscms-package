<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Features\Admin;

use Kladero\VeraTag\Domain\Value\HostSetupState;
use Kladero\VeraTag\Features\Renderer\RendererCache;
use Kladero\VeraTag\Persistence\SettingsRepository;
use Kladero\VeraTag\Settings\SecretVault;

/** The setup checklist: only checks whose state can change. */
final readonly class HostSetup
{
    public function __construct(
        private SettingsRepository $settings,
        private SecretVault $vault,
        private RendererCache $renderers
    ) {
    }

    /** @return array{title: string, checks: list<array<string,string>>, actionLabel: string, actionRequired: bool} */
    public function status(): array
    {
        $heartbeat = $this->settings->load()->heartbeatAt;
        $checks = [
            $this->check(
                'secret',
                'Encryption key',
                $this->vault->configured(),
                'Set VERATAG_STORAGE_KEY to the base64 of 32 random bytes for the web server and the command line.'
            ),
            $this->check(
                'scheduler',
                'Scheduled synchronization',
                $heartbeat !== null && $heartbeat >= gmdate('Y-m-d H:i:s', time() - 180),
                'Run ./flow veratag:sync every minute, as the web server user and with the same FLOW_CONTEXT as the site.'
            ),
            $this->check(
                'renderer',
                'Render script storage',
                $this->renderers->writable(),
                'The web server user and the scheduled command must be able to write to Data/Persistent/Kladero.VeraTag.'
            ),
        ];
        return [
            'title' => 'Neos package setup', 'checks' => $checks, 'actionLabel' => 'Recheck Neos setup',
            'actionRequired' => in_array(HostSetupState::ACTION_REQUIRED->value, array_column($checks, 'state'), true),
        ];
    }

    /** @return array<string,string> */
    private function check(string $id, string $label, bool $ok, string $detail): array
    {
        return ['id' => $id, 'label' => $label, 'state' => ($ok ? HostSetupState::OK : HostSetupState::ACTION_REQUIRED)->value, 'detail' => $detail];
    }
}
