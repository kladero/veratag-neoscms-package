<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Domain\Decoder;

use Kladero\VeraTag\Domain\Error\ProtocolViolation;
use Kladero\VeraTag\Domain\Value\JsonList;
use Kladero\VeraTag\Domain\Value\JsonObject;

final class JsonDecoder
{
    public static function object(string $json, string $context): JsonObject
    {
        try {
            $native = json_decode($json, false, 128, JSON_THROW_ON_ERROR);
        } catch (\JsonException $error) {
            throw new ProtocolViolation('Invalid JSON: ' . $context, 0, $error);
        }
        return self::asObject(self::decodeNative($native), $context);
    }

    // Native JSON decoder returns untyped data; validate recursively at this boundary.
    private static function decodeNative(mixed $value): JsonObject|JsonList|string|int|float|bool|null
    {
        if ($value instanceof \stdClass) {
            $fields = [];
            foreach (get_object_vars($value) as $key => $item) {
                $fields[$key] = self::decodeNative($item);
            }
            return new JsonObject($fields);
        }
        if (is_array($value)) {
            if (!array_is_list($value)) {
                throw new ProtocolViolation('Expected JSON list.');
            }
            $items = [];
            foreach ($value as $item) {
                $items[] = self::decodeNative($item);
            }
            return new JsonList($items);
        }
        if ($value === null || is_string($value) || is_int($value) || is_bool($value)) {
            return $value;
        }
        if (is_float($value) && is_finite($value)) {
            return $value;
        }
        throw new ProtocolViolation('Invalid JSON value.');
    }

    public static function asObject(JsonObject|JsonList|string|int|float|bool|null $value, string $key): JsonObject
    {
        if (!$value instanceof JsonObject) {
            throw new ProtocolViolation('Expected JSON object: ' . $key);
        }
        return $value;
    }

    public static function asString(JsonObject|JsonList|string|int|float|bool|null $value, string $key): string
    {
        if (!is_string($value)) {
            throw new ProtocolViolation('Expected JSON string: ' . $key);
        }
        return $value;
    }

    public static function requireString(JsonObject $object, string $key): string
    {
        return self::asString($object->get($key), $key);
    }

    public static function requireNonEmptyString(JsonObject $object, string $key): string
    {
        $value = self::requireString($object, $key);
        if (trim($value) === '') {
            throw new ProtocolViolation('Empty JSON string: ' . $key);
        }
        return $value;
    }

    public static function nullableString(JsonObject $object, string $key): ?string
    {
        $value = $object->get($key);
        return $value === null ? null : self::asString($value, $key);
    }

    public static function requireBoolean(JsonObject $object, string $key): bool
    {
        $value = $object->get($key);
        if (!is_bool($value)) {
            throw new ProtocolViolation('Expected JSON boolean: ' . $key);
        }
        return $value;
    }

    public static function nullableBoolean(JsonObject $object, string $key): ?bool
    {
        return $object->get($key) === null ? null : self::requireBoolean($object, $key);
    }

    public static function nullableInteger(JsonObject $object, string $key): ?int
    {
        $value = $object->get($key);
        if ($value !== null && !is_int($value)) {
            throw new ProtocolViolation('Expected JSON integer: ' . $key);
        }
        return $value;
    }

    /** @return list<JsonObject|JsonList|string|int|float|bool|null> */
    public static function requireList(JsonObject $object, string $key): array
    {
        $value = $object->get($key);
        if (!$value instanceof JsonList) {
            throw new ProtocolViolation('Expected JSON list: ' . $key);
        }
        return $value->values;
    }

    /** @return array<string|int, JsonObject|JsonList|string|int|float|bool|null> */
    public static function requireMap(JsonObject $object, string $key): array
    {
        return self::asObject($object->get($key), $key)->values;
    }
}
