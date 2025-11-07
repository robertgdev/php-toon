<?php

namespace RobertGDev\Toon;

class Constants
{
    // List markers
    public const LIST_ITEM_MARKER = '-';
    public const LIST_ITEM_PREFIX = '- ';

    // Structural characters
    public const COMMA = ',';
    public const COLON = ':';
    public const SPACE = ' ';
    public const PIPE = '|';
    public const HASH = '#';

    // Brackets and braces
    public const OPEN_BRACKET = '[';
    public const CLOSE_BRACKET = ']';
    public const OPEN_BRACE = '{';
    public const CLOSE_BRACE = '}';

    // Literals
    public const NULL_LITERAL = 'null';
    public const TRUE_LITERAL = 'true';
    public const FALSE_LITERAL = 'false';

    // Escape characters
    public const BACKSLASH = '\\';
    public const DOUBLE_QUOTE = '"';
    public const NEWLINE = "\n";
    public const CARRIAGE_RETURN = "\r";
    public const TAB = "\t";

    // Delimiters
    public const DELIMITERS = [
        'comma' => ',',
        'tab' => "\t",
        'pipe' => '|',
    ];

    public const DEFAULT_DELIMITER = ',';
}