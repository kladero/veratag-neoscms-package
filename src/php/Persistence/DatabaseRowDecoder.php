<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Persistence;

use Kladero\VeraTag\Domain\Error\PersistenceException;

final class DatabaseRowDecoder
{
    // DBAL returns untyped driver values; validate immediately on row hydration.
    public static function settings(array $row): SettingsState
    {
        return new SettingsState(
            self::nullableString($row, 'pull_key'),
            self::nullableString($row, 'push_secret'),
            self::boolean($row, 'push_enabled'),
            self::nullableString($row, 'push_endpoint'),
            self::nullableString($row, 'verification_token'),
            self::boolean($row, 'connected_once'),
            self::nullableString($row, 'next_pull_at'),
            self::nullableString($row, 'next_render_at'),
            self::nullableString($row, 'heartbeat_at'),
            self::nullableString($row, 'authorization_at'),
            self::nullableString($row, 'pull_status'),
            self::nullableString($row, 'channel_details'),
        );
    }

    /** @param array<string,mixed> $row Driver boundary. */
    public static function text(array $row, string $key): string
    {
        $value = self::nullableString($row, $key);
        if ($value === null) {
            throw new PersistenceException('Missing stored text: ' . $key);
        }
        return $value;
    }

    /** @param array<string,mixed> $row Driver boundary. */
    public static function number(array $row, string $key): int
    {
        $value = $row[$key] ?? null;
        if (is_int($value)) {
            return $value;
        }
        if (is_string($value) && ctype_digit($value)) {
            return (int) $value;
        }
        throw new PersistenceException('Invalid stored number: ' . $key);
    }

    /**
     * A stored JSON column, handed on as native JSON for the snapshot decoder to validate.
     *
     * @param array<string,mixed> $row Driver boundary.
     */
    public static function json(array $row, string $key): mixed
    {
        try {
            return json_decode(self::text($row, $key), false, 128, JSON_THROW_ON_ERROR);
        } catch (\JsonException $error) {
            throw new PersistenceException('Invalid stored JSON: ' . $key, 0, $error);
        }
    }

    /** DATETIME columns hold UTC. */
    public static function utc(string $value): string
    {
        $time = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $value, new \DateTimeZone('UTC'));
        if ($time === false) {
            throw new PersistenceException('Invalid stored time.');
        }
        return $time->format(\DateTimeInterface::ATOM);
    }

    /** @param array<string,mixed> $row Driver boundary. */
    public static function nullableString(array $row, string $key): ?string
    {
        if (!array_key_exists($key, $row) || ($row[$key] !== null && !is_string($row[$key]))) {
            throw new PersistenceException('Invalid stored string: ' . $key);
        }
        return $row[$key];
    }

    /** @param array<string,mixed> $row Driver boundary. */
    public static function boolean(array $row, string $key): bool
    {
        if (!array_key_exists($key, $row)) {
            throw new PersistenceException('Missing stored flag: ' . $key);
        }
        return match ($row[$key]) {
            0, '0', false => false,
            1, '1', true => true,
            default => throw new PersistenceException('Invalid stored flag: ' . $key),
        };
    }
}
