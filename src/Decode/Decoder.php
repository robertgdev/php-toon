<?php

namespace RobertGDev\Toon\Decode;

use RobertGDev\Toon\Constants;
use RobertGDev\Toon\Types\DecodeOptions;

class Decoder
{
    public static function decode(string $input, DecodeOptions $options): mixed
    {
        if (empty($input)) {
            throw new \TypeError('Cannot decode empty input: input must be a non-empty string');
        }

        $scanner = new Scanner($input, $options);
        $cursor = $scanner->getCursor();

        if ($cursor->atEnd()) {
            throw new \TypeError('Cannot decode empty input: input must be a non-empty string');
        }

        $result = Parser::decodeValueFromLines($cursor, $options);
        
        // Convert associative arrays to StdClass if requested
        if ($options->objectsAsStdClass) {
            return self::convertToStdClass($result);
        }
        
        return $result;
    }

    /**
     * Recursively convert associative arrays to StdClass objects.
     */
    private static function convertToStdClass(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }

        // Check if it's an associative array (not sequential)
        if (array_keys($value) !== range(0, count($value) - 1)) {
            // It's associative - convert to StdClass
            $obj = new \StdClass();
            foreach ($value as $key => $val) {
                $obj->$key = self::convertToStdClass($val);
            }
            return $obj;
        }

        // It's sequential - process array elements recursively
        return array_map(fn($item) => self::convertToStdClass($item), $value);
    }
}