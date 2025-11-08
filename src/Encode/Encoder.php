<?php

namespace RobertGDev\Toon\Encode;

use RobertGDev\Toon\Constants;
use RobertGDev\Toon\Types\EncodeOptions;

class Encoder
{
    public static function encode(mixed $input, EncodeOptions $options): string
    {
        // Handle empty objects before normalization (StdClass with no properties)
        if (is_object($input) && !($input instanceof \DateTimeInterface) && get_object_vars($input) === []) {
            return '';
        }
        
        $normalized = Normalizer::normalize($input);
        return self::encodeValue($normalized, $options);
    }

    private static function encodeValue(mixed $value, EncodeOptions $options): string
    {
        if (Normalizer::isPrimitive($value)) {
            return Primitives::encodePrimitive($value, $options->delimiter);
        }

        $writer = new Writer($options->indent);

        if (Normalizer::isArray($value)) {
            /** @var array<mixed> $value */
            self::encodeArray(null, $value, $writer, 0, $options);
        } elseif (Normalizer::isObject($value)) {
            /** @var array<string, mixed> $value */
            self::encodeObject($value, $writer, 0, $options);
        }

        return $writer->toString();
    }

    /** @param array<string, mixed> $value */
    private static function encodeObject(array $value, Writer $writer, int $depth, EncodeOptions $options): void
    {
        foreach ($value as $key => $val) {
            self::encodeKeyValuePair((string) $key, $val, $writer, $depth, $options);
        }
    }

    private static function encodeKeyValuePair(string $key, mixed $value, Writer $writer, int $depth, EncodeOptions $options): void
    {
        $encodedKey = Primitives::encodeKey($key);

        if (Normalizer::isPrimitive($value)) {
            $writer->push($depth, "{$encodedKey}: " . Primitives::encodePrimitive($value, $options->delimiter));
        } elseif (Normalizer::isArray($value)) {
            /** @var array<mixed> $value */
            self::encodeArray($key, $value, $writer, $depth, $options);
        } elseif (Normalizer::isObject($value)) {
            /** @var array<string, mixed> $value */
            // Remove the empty object marker if present
            $cleanValue = $value;
            if (isset($value['__toon_empty_object__'])) {
                $cleanValue = [];
            }
            
            $keys = array_keys($cleanValue);
            if (empty($keys)) {
                $writer->push($depth, "{$encodedKey}:");
            } else {
                $writer->push($depth, "{$encodedKey}:");
                self::encodeObject($cleanValue, $writer, $depth + 1, $options);
            }
        }
    }

    /** @param array<mixed> $value */
    private static function encodeArray(?string $key, array $value, Writer $writer, int $depth, EncodeOptions $options): void
    {
        if (empty($value)) {
            $header = Primitives::formatHeader(0, $key, null, $options->delimiter, $options->lengthMarker);
            $writer->push($depth, $header);
            return;
        }

        // Primitive array
        if (Normalizer::isArrayOfPrimitives($value)) {
            $formatted = self::encodeInlineArrayLine($value, $options->delimiter, $key, $options->lengthMarker);
            $writer->push($depth, $formatted);
            return;
        }

        // Array of arrays (all primitives)
        if (Normalizer::isArrayOfArrays($value)) {
            $allPrimitiveArrays = true;
            foreach ($value as $arr) {
                /** @var array<mixed> $arr */
                if (!Normalizer::isArrayOfPrimitives($arr)) {
                    $allPrimitiveArrays = false;
                    break;
                }
            }
            if ($allPrimitiveArrays) {
                /** @var array<array<mixed>> $value */
                self::encodeArrayOfArraysAsListItems($key, $value, $writer, $depth, $options);
                return;
            }
        }

        // Array of objects
        if (Normalizer::isArrayOfObjects($value)) {
            /** @var array<array<string, mixed>> $value */
            $header = self::extractTabularHeader($value);
            if ($header !== null) {
                self::encodeArrayOfObjectsAsTabular($key, $value, $header, $writer, $depth, $options);
            } else {
                self::encodeMixedArrayAsListItems($key, $value, $writer, $depth, $options);
            }
            return;
        }

        // Mixed array: fallback to expanded format
        self::encodeMixedArrayAsListItems($key, $value, $writer, $depth, $options);
    }

    /** @param array<array<mixed>> $values */
    private static function encodeArrayOfArraysAsListItems(?string $prefix, array $values, Writer $writer, int $depth, EncodeOptions $options): void
    {
        $header = Primitives::formatHeader(count($values), $prefix, null, $options->delimiter, $options->lengthMarker);
        $writer->push($depth, $header);

        foreach ($values as $arr) {
            if (Normalizer::isArrayOfPrimitives($arr)) {
                $inline = self::encodeInlineArrayLine($arr, $options->delimiter, null, $options->lengthMarker);
                $writer->pushListItem($depth + 1, $inline);
            }
        }
    }

    /** @param array<mixed> $values */
    private static function encodeInlineArrayLine(array $values, string $delimiter, ?string $prefix, string|false $lengthMarker): string
    {
        $header = Primitives::formatHeader(count($values), $prefix, null, $delimiter, $lengthMarker);
        $joinedValue = Primitives::encodeAndJoinPrimitives($values, $delimiter);

        if (empty($values)) {
            return $header;
        }
        return "{$header} {$joinedValue}";
    }

    /**
     * @param array<array<string, mixed>> $rows
     * @param array<string> $header
     */
    private static function encodeArrayOfObjectsAsTabular(?string $prefix, array $rows, array $header, Writer $writer, int $depth, EncodeOptions $options): void
    {
        $formattedHeader = Primitives::formatHeader(count($rows), $prefix, $header, $options->delimiter, $options->lengthMarker);
        $writer->push($depth, $formattedHeader);

        self::writeTabularRows($rows, $header, $writer, $depth + 1, $options);
    }

    /**
     * @param array<array<string, mixed>> $rows
     * @return array<string>|null
     */
    private static function extractTabularHeader(array $rows): ?array
    {
        if (empty($rows)) {
            return null;
        }

        $firstRow = $rows[0];
        $firstKeys = array_keys($firstRow);

        if (empty($firstKeys)) {
            return null;
        }

        if (self::isTabularArray($rows, $firstKeys)) {
            return $firstKeys;
        }

        return null;
    }

    /**
     * @param array<array<string, mixed>> $rows
     * @param array<string> $header
     */
    private static function isTabularArray(array $rows, array $header): bool
    {
        foreach ($rows as $row) {
            $keys = array_keys($row);

            if (count($keys) !== count($header)) {
                return false;
            }

            foreach ($header as $key) {
                if (!array_key_exists($key, $row)) {
                    return false;
                }
                if (!Normalizer::isPrimitive($row[$key])) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * @param array<array<string, mixed>> $rows
     * @param array<string> $header
     */
    private static function writeTabularRows(array $rows, array $header, Writer $writer, int $depth, EncodeOptions $options): void
    {
        foreach ($rows as $row) {
            $values = array_map(fn($key) => $row[$key], $header);
            $joinedValue = Primitives::encodeAndJoinPrimitives($values, $options->delimiter);
            $writer->push($depth, $joinedValue);
        }
    }

    /** @param array<mixed> $items */
    private static function encodeMixedArrayAsListItems(?string $prefix, array $items, Writer $writer, int $depth, EncodeOptions $options): void
    {
        $header = Primitives::formatHeader(count($items), $prefix, null, $options->delimiter, $options->lengthMarker);
        $writer->push($depth, $header);

        foreach ($items as $item) {
            self::encodeListItemValue($item, $writer, $depth + 1, $options);
        }
    }

    private static function encodeListItemValue(mixed $value, Writer $writer, int $depth, EncodeOptions $options): void
    {
        if (Normalizer::isPrimitive($value)) {
            $writer->pushListItem($depth, Primitives::encodePrimitive($value, $options->delimiter));
        } elseif (Normalizer::isArray($value)) {
            /** @var array<mixed> $value */
            if (Normalizer::isArrayOfPrimitives($value)) {
                $inline = self::encodeInlineArrayLine($value, $options->delimiter, null, $options->lengthMarker);
                $writer->pushListItem($depth, $inline);
            }
        } elseif (Normalizer::isObject($value)) {
            /** @var array<string, mixed> $value */
            self::encodeObjectAsListItem($value, $writer, $depth, $options);
        }
    }

    /** @param array<string, mixed> $obj */
    private static function encodeObjectAsListItem(array $obj, Writer $writer, int $depth, EncodeOptions $options): void
    {
        $keys = array_keys($obj);

        if (empty($keys)) {
            $writer->push($depth, Constants::LIST_ITEM_MARKER);
            return;
        }

        // First key-value on the same line as "- "
        $firstKey = $keys[0];
        $encodedKey = Primitives::encodeKey($firstKey);
        $firstValue = $obj[$firstKey];

        if (Normalizer::isPrimitive($firstValue)) {
            $writer->pushListItem($depth, "{$encodedKey}: " . Primitives::encodePrimitive($firstValue, $options->delimiter));
        } elseif (Normalizer::isArray($firstValue)) {
            /** @var array<mixed> $firstValue */
            $arrayValue = $firstValue;
            if (Normalizer::isArrayOfPrimitives($arrayValue)) {
                $formatted = self::encodeInlineArrayLine($arrayValue, $options->delimiter, $firstKey, $options->lengthMarker);
                $writer->pushListItem($depth, $formatted);
            } elseif (Normalizer::isArrayOfObjects($arrayValue)) {
                /** @var array<array<string, mixed>> $arrayValue */
                $header = self::extractTabularHeader($arrayValue);
                if ($header !== null) {
                    $formattedHeader = Primitives::formatHeader(count($arrayValue), $firstKey, $header, $options->delimiter, $options->lengthMarker);
                    $writer->pushListItem($depth, $formattedHeader);
                    self::writeTabularRows($arrayValue, $header, $writer, $depth + 1, $options);
                } else {
                    $writer->pushListItem($depth, "{$encodedKey}[" . count($arrayValue) . "]:");
                    foreach ($arrayValue as $item) {
                        /** @var array<string, mixed> $item */
                        self::encodeObjectAsListItem($item, $writer, $depth + 1, $options);
                    }
                }
            } else {
                $writer->pushListItem($depth, "{$encodedKey}[" . count($arrayValue) . "]:");
                foreach ($arrayValue as $item) {
                    self::encodeListItemValue($item, $writer, $depth + 1, $options);
                }
            }
        } elseif (Normalizer::isObject($firstValue)) {
            /** @var array<string, mixed> $firstValue */
            $nestedKeys = array_keys($firstValue);
            if (empty($nestedKeys)) {
                $writer->pushListItem($depth, "{$encodedKey}:");
            } else {
                $writer->pushListItem($depth, "{$encodedKey}:");
                self::encodeObject($firstValue, $writer, $depth + 2, $options);
            }
        }

        // Remaining keys on indented lines
        for ($i = 1; $i < count($keys); $i++) {
            $key = $keys[$i];
            self::encodeKeyValuePair($key, $obj[$key], $writer, $depth + 1, $options);
        }
    }
}