<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Persistence;

use Doctrine\ORM\EntityManagerInterface;
use Kladero\VeraTag\Domain\Error\PersistenceException;

final readonly class SettingsRepository
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function load(): SettingsState
    {
        $row = $this->entityManager->getConnection()->fetchAssociative('SELECT * FROM veratag_settings WHERE id = 1');
        if ($row === false) {
            throw new PersistenceException('Settings row missing. Run the package migration.');
        }
        return DatabaseRowDecoder::settings($row);
    }

    public function save(SettingsState $state): void
    {
        $this->entityManager->getConnection()->update('veratag_settings', [
            'pull_key' => $state->pullKey,
            'push_secret' => $state->pushSecret,
            'push_enabled' => $state->pushEnabled ? 1 : 0,
            'push_endpoint' => $state->pushEndpoint,
            'verification_token' => $state->verificationToken,
            'connected_once' => $state->connectedOnce ? 1 : 0,
            'next_pull_at' => $state->nextPullAt,
            'next_render_at' => $state->nextRenderAt,
            'heartbeat_at' => $state->heartbeatAt,
            'authorization_at' => $state->authorizationAt,
            'pull_status' => $state->pullStatus,
            'channel_details' => $state->channelDetails,
        ], ['id' => 1]);
    }

    /** @param array<string, string|int|null> $columns column names of veratag_settings with their new values */
    public function update(array $columns): void
    {
        $this->entityManager->getConnection()->update('veratag_settings', $columns, ['id' => 1]);
    }

    public function clearForReset(): void
    {
        $this->save(new SettingsState(
            null,
            null,
            false,
            null,
            null,
            false,
            null,
            null,
            null,
            null,
            null,
            null,
        ));
    }

    public function acquireLifecycleLock(int $timeoutSeconds): LockHandle
    {
        $database = $this->entityManager->getConnection()->fetchOne('SELECT DATABASE()');
        if (!is_string($database) || $database === '') {
            throw new PersistenceException('Cannot determine lifecycle lock scope.');
        }
        $name = 'veratag:' . substr(hash('sha256', $database), 0, 48);
        $result = $this->entityManager->getConnection()->fetchOne('SELECT GET_LOCK(?, ?)', [$name, $timeoutSeconds]);
        if ($result !== 1 && $result !== '1') {
            throw new PersistenceException('Lifecycle operation is already in progress.');
        }
        return new LockHandle($this->entityManager->getConnection(), $name);
    }
}
