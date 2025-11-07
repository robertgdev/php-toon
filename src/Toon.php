<?php

namespace RobertGDev\Toon;

use RobertGDev\Toon\Types\DecodeOptions;
use RobertGDev\Toon\Types\EncodeOptions;
use RobertGDev\Toon\Encode\Encoder;
use RobertGDev\Toon\Decode\Decoder;

class Toon
{
    /**
     * Encode a PHP value to TOON format.
     *
     * @param mixed $input The value to encode
     * @param EncodeOptions|null $options Encoding options
     * @return string The TOON-formatted string
     */
    public static function encode(mixed $input, ?EncodeOptions $options = null): string
    {
        $options = $options ?? new EncodeOptions();
        return Encoder::encode($input, $options);
    }

    /**
     * Decode a TOON-formatted string to a PHP value.
     *
     * @param string $input The TOON-formatted string
     * @param DecodeOptions|null $options Decoding options
     * @return mixed The decoded PHP value
     * @throws \TypeError If input is empty
     */
    public static function decode(string $input, ?DecodeOptions $options = null): mixed
    {
        $options = $options ?? new DecodeOptions();
        return Decoder::decode($input, $options);
    }
}