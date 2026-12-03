<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Settings;

use Kladero\VeraTag\Backend\BearerCredential;
use Kladero\VeraTag\Persistence\SettingsRepository;

/** The channel API key as it is stored: encrypted. */
final readonly class Connection
{
    public function __construct(private SettingsRepository $settings, private SecretVault $vault)
    {
    }

    public function apiKey(): string
    {
        $state = $this->settings->load();
        return $state->pullKey === null ? '' : $this->vault->decrypt($state->pullKey);
    }

    public function credential(): ?BearerCredential
    {
        $key = $this->apiKey();
        return $key === '' ? null : new BearerCredential($key);
    }

    public function save(string $apiKey): void
    {
        $this->settings->update(['pull_key' => $apiKey === '' ? null : $this->vault->encrypt($apiKey)]);
    }
}
