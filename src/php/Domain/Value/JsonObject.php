<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Domain\Value;

use Kladero\VeraTag\Domain\Error\ProtocolViolation;

final readonly class JsonObject implements \JsonSerializable
{
    /** @param array<string|int, JsonObject|JsonList|string|int|float|bool|null> $values */
    public function __construct(public array $values)
    {
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->values);
    }

    public function get(string $key): JsonObject|JsonList|string|int|float|bool|null
    {
        if (!$this->has($key)) {
            throw new ProtocolViolation('Missing JSON property: ' . $key);
        }
        return $this->values[$key];
    }

    public function jsonSerialize(): object
    {
        $object = new \stdClass();
        foreach ($this->values as $key => $value) {
            $object->{(string) $key} = $value;
        }
        return $object;
    }
}
