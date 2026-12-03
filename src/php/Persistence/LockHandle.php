<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Persistence;

use Doctrine\DBAL\Connection;
use Kladero\VeraTag\Domain\Error\PersistenceException;

final class LockHandle
{
    private bool $released = false;

    public function __construct(private readonly Connection $connection, private readonly string $name)
    {
    }

    public function release(): void
    {
        if ($this->released) {
            throw new PersistenceException('Lifecycle lock was already released.');
        }
        $result = $this->connection->fetchOne('SELECT RELEASE_LOCK(?)', [$this->name]);
        if ($result !== 1 && $result !== '1') {
            throw new PersistenceException('Unable to release lifecycle lock.');
        }
        $this->released = true;
    }
}
