<?php

namespace RobertGDev\Toon\Shared;

use RobertGDev\Toon\Constants;

use function Safe\preg_match;

/**
 * Validation utilities for determining when strings and keys need quoting.
 */
class Validation
{
    /**
     * Checks if a key can be used without quotes.
     * Valid unquoted keys must start with a letter or underscore,
     * followed by letters, digits, underscores, or dots.
     */
    public static function isValidUnquotedKey(string $key): bool
    {
        return preg_match('/^[A-Z_][\w.]*$/i', $key) === 1;
    }

    /**
     * Determines if a string value can be safely encoded without quotes.
     * 
     * A string needs quoting if it:
     * - Is empty
     * - Has leading or trailing whitespace
     * - Could be confused with a literal (boolean, null, number)
     * - Contains structural characters (colons, brackets, braces)
     * - Contains quotes or backslashes (need escaping)
     * - Contains control characters (newlines, tabs, etc.)
     * - Contains the active delimiter
     * - Starts with a list marker (hyphen)
     */
    public static function isSafeUnquoted(string $value, string $delimiter = Constants::COMMA): bool
    {
        // Empty string needs quotes
        if ($value === '') {
            return false;
        }

        // Leading or trailing spaces need quotes
        if ($value !== trim($value)) {
            return false;
        }

        // String looks like a boolean or null
        if (LiteralUtils::isBooleanOrNullLiteral($value)) {
            return false;
        }

        // String looks like a number
        if (LiteralUtils::isNumericLike($value)) {
            return false;
        }

        // Contains structural characters (colon, brackets, braces, comma, hyphen)
        if (preg_match('/[\[\]{}:,\-]/', $value) === 1) {
            return false;
        }

        // Contains the active delimiter
        if (str_contains($value, $delimiter)) {
            return false;
        }

        // Contains control characters that need escaping
        if (StringUtils::hasControlChars($value)) {
            return false;
        }

        // Starts with list marker (hyphen followed by space)
        if (str_starts_with($value, Constants::LIST_ITEM_MARKER)) {
            return false;
        }

        return true;
    }
}