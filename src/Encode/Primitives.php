<?php

namespace RobertGDev\Toon\Encode;

use RobertGDev\Toon\Constants;
use RobertGDev\Toon\Shared\LiteralUtils;
use RobertGDev\Toon\Shared\StringUtils;
use RobertGDev\Toon\Shared\Validation;

class Primitives
{
    /**
     * Encode a primitive value and escape if necessary.
     */
    public static function encodePrimitive(mixed $value, string $delimiter): string
    {
        if ($value === null) {
            return Constants::NULL_LITERAL;
        }

        if (is_bool($value)) {
            return $value ? Constants::TRUE_LITERAL : Constants::FALSE_LITERAL;
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        if (is_string($value)) {
            return self::encodeString($value, $delimiter);
        }

        return Constants::NULL_LITERAL;
    }

    /**
     * Encode a string, adding quotes and escaping when necessary.
     */
    public static function encodeString(string $value, string $delimiter): string
    {
        if (!Validation::isSafeUnquoted($value, $delimiter)) {
            return '"' . StringUtils::escape($value) . '"';
        }
        return $value;
    }

    /**
     * Encode a key, adding quotes and escaping when necessary.
     */
    public static function encodeKey(string $key): string
    {
        if (!Validation::isValidUnquotedKey($key)) {
            return '"' . StringUtils::escape($key) . '"';
        }
        return $key;
    }

    /**
     * Encode and join primitive values.
     */
    /** @param array<mixed> $values */
    public static function encodeAndJoinPrimitives(array $values, string $delimiter): string
    {
        $encoded = array_map(fn($v) => self::encodePrimitive($v, $delimiter), $values);
        return implode($delimiter, $encoded);
    }

    /**
     * Format an array header.
     */
    /** @param ?array<string> $fields */
    public static function formatHeader(
        int $length,
        ?string $key = null,
        ?array $fields = null,
        string $delimiter = Constants::DEFAULT_DELIMITER,
        string|false $lengthMarker = false
    ): string {
        $lengthStr = $lengthMarker === '#' ? "#{$length}" : (string) $length;
        $delimiterStr = $delimiter !== Constants::COMMA ? $delimiter : '';

        $header = "[{$lengthStr}{$delimiterStr}]";

        if ($fields !== null && count($fields) > 0) {
            $encodedFields = array_map(fn($f) => self::encodeKey($f), $fields);
            $fieldsStr = implode($delimiter, $encodedFields);
            $header .= "{{$fieldsStr}}";
        }

        $header .= ':';

        if ($key !== null) {
            $encodedKey = self::encodeKey($key);
            return "{$encodedKey}{$header}";
        }

        return $header;
    }
}