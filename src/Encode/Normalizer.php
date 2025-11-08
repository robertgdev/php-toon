<?php

namespace RobertGDev\Toon\Encode;

class Normalizer
{
    /**
     * Normalize a PHP value to a JSON-serializable format.
     */
    public static function normalize(mixed $value): mixed
    {
        // Handle null, booleans, and valid numbers
        if ($value === null || is_bool($value)) {
            return $value;
        }

        if (is_int($value) || is_float($value)) {
            if (is_finite($value)) {
                return $value;
            }
            return null; // NaN, Infinity, -Infinity
        }

        // Handle strings
        if (is_string($value)) {
            return $value;
        }

        // Handle arrays (check if associative or sequential)
        if (is_array($value)) {
            // Check if it's an associative array (object-like)
            if (self::isAssociativeArray($value)) {
                $result = [];
                foreach ($value as $key => $val) {
                    $result[$key] = self::normalize($val);
                }
                return $result;
            }
            // Sequential array
            return array_values(array_map(fn($v) => self::normalize($v), $value));
        }

        // Handle objects
        if (is_object($value)) {
            // Handle DateTimeInterface
            if ($value instanceof \DateTimeInterface) {
                return $value->format('Y-m-d\TH:i:s.v\Z');
            }

            // Convert objects to associative arrays (preserves object semantics)
            $result = [];
            foreach (get_object_vars($value) as $key => $val) {
                $result[$key] = self::normalize($val);
            }
            
            // Mark empty objects with a special internal key to preserve object semantics
            if (empty($result)) {
                $result['__toon_empty_object__'] = true;
            }
            
            return $result;
        }

        // Default: convert to null
        return null;
    }

    /** @param array<mixed> $array */
    private static function isAssociativeArray(array $array): bool
    {
        // Check for empty object marker
        if (isset($array['__toon_empty_object__']) && $array['__toon_empty_object__'] === true) {
            return true;
        }

        if (empty($array)) {
            return false; // Empty arrays treated as sequential arrays []
        }
        return array_keys($array) !== range(0, count($array) - 1);
    }

    /** @param array<mixed> $array */
    public static function isArrayOfPrimitives(array $array): bool
    {
        foreach ($array as $item) {
            if (!self::isPrimitive($item)) {
                return false;
            }
        }
        return true;
    }

    /** @param array<mixed> $array */
    public static function isArrayOfObjects(array $array): bool
    {
        foreach ($array as $item) {
            if (!is_array($item) || !self::isAssociativeArray($item)) {
                return false;
            }
        }
        return true;
    }

    /** @param array<mixed> $array */
    public static function isArrayOfArrays(array $array): bool
    {
        foreach ($array as $item) {
            if (!is_array($item) || self::isAssociativeArray($item)) {
                return false;
            }
        }
        return true;
    }

    public static function isPrimitive(mixed $value): bool
    {
        return $value === null || is_bool($value) || is_int($value) || is_float($value) || is_string($value);
    }

    public static function isObject(mixed $value): bool
    {
        // An array is an object if it's associative (has string keys or is not sequential)
        // Empty arrays from StdClass are also objects
        return is_array($value) && self::isAssociativeArray($value);
    }

    public static function isArray(mixed $value): bool
    {
        return is_array($value) && !self::isAssociativeArray($value);
    }
}