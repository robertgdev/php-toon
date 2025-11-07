<?php

namespace RobertGDev\Toon\Types;

class DecodeOptions
{
    /**
     * Number of spaces per indentation level.
     */
    public int $indent;

    /**
     * When true, enforce strict validation of array lengths and tabular row counts.
     */
    public bool $strict;

    /**
     * When true, decode objects as StdClass instances instead of associative arrays.
     * This provides better symmetry with encoding and enables perfect round-trips.
     */
    public bool $objectsAsStdClass;

    public function __construct(int $indent = 2, bool $strict = true, bool $objectsAsStdClass = false)
    {
        $this->indent = $indent;
        $this->strict = $strict;
        $this->objectsAsStdClass = $objectsAsStdClass;
    }
}