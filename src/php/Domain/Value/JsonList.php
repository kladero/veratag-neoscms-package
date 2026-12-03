<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Domain\Value;

final readonly class JsonList implements \JsonSerializable
{
    /** @param list<JsonObject|JsonList|string|int|float|bool|null> $values */
    public function __construct(public array $values)
    {
    }

    /** @return list<JsonObject|JsonList|string|int|float|bool|null> */
    public function jsonSerialize(): array
    {
        return $this->values;
    }
}
