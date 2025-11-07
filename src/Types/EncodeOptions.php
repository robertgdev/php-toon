<?php

namespace RobertGDev\Toon\Types;

use RobertGDev\Toon\Constants;

class EncodeOptions
{
    /**
     * Number of spaces per indentation level.
     */
    public int $indent;

    /**
     * Delimiter to use for tabular array rows and inline primitive arrays.
     */
    public string $delimiter;

    /**
     * Optional marker to prefix array lengths in headers.
     * When set to '#', arrays render as [#N] instead of [N].
     */
    public string|false $lengthMarker;

    public function __construct(
        int $indent = 2,
        string $delimiter = Constants::DEFAULT_DELIMITER,
        string|false $lengthMarker = false
    ) {
        $this->indent = $indent;
        $this->delimiter = $delimiter;
        $this->lengthMarker = $lengthMarker;
    }
}