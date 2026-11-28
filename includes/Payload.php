<?php

declare(strict_types=1);

namespace Send2Api\GravityForms;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * JSON bodies Send2Api documents for Gravity Forms.
 *
 * Named fields become input.body.email. A full entry keeps Gravity Forms field
 * ids, so input.body["1.3"] still works. Send2Api rejects JSON larger than 1 MiB.
 */
final class Payload
{
    public const MAX_BYTES = 1048576;

    /**
     * @param array<mixed> $fields
     * @return array<string, mixed>
     */
    public static function named(array $fields): array
    {
        $payload = [];
        foreach ($fields as $key => $value) {
            $name = trim((string) $key);
            if (!self::isFieldKey($name) || self::unsupported($value)) {
                continue;
            }
            $payload[$name] = self::normalize($value);
        }

        return $payload;
    }

    /**
     * @param array<mixed> $entry
     * @return array<string, mixed>
     */
    public static function fullEntry(array $entry): array
    {
        $payload = [];
        foreach ($entry as $key => $value) {
            if (self::unsupported($value)) {
                continue;
            }
            $payload[(string) $key] = self::normalize($value);
        }

        return $payload;
    }

    public static function isFieldKey(string $key): bool
    {
        return preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $key) === 1;
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function encode(array $payload): ?string
    {
        $json = json_encode(
            self::toObject($payload),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
        );

        return is_string($json) ? $json : null;
    }

    public static function exceedsLimit(string $json): bool
    {
        return strlen($json) > self::MAX_BYTES;
    }

    /**
     * @param array<mixed> $payload
     */
    private static function toObject(array $payload): \stdClass
    {
        $object = new \stdClass();
        foreach ($payload as $key => $value) {
            $object->{(string) $key} = self::normalize($value);
        }

        return $object;
    }

    private static function normalize(mixed $value): mixed
    {
        if (is_array($value)) {
            if (self::isList($value)) {
                $list = [];
                foreach ($value as $item) {
                    if (self::unsupported($item)) {
                        continue;
                    }
                    $list[] = self::normalize($item);
                }

                return $list;
            }

            return self::toObject($value);
        }

        if (is_float($value) && !is_finite($value)) {
            return null;
        }

        if (is_string($value) || is_int($value) || is_float($value) || is_bool($value) || $value === null) {
            return $value;
        }

        return null;
    }

    private static function unsupported(mixed $value): bool
    {
        return is_object($value) || is_resource($value);
    }

    /**
     * @param array<mixed> $value
     */
    private static function isList(array $value): bool
    {
        $index = 0;
        foreach ($value as $key => $unused) {
            if ($key !== $index) {
                return false;
            }
            $index++;
        }

        return true;
    }
}
