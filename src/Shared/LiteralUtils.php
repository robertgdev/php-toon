<?php

namespace RobertGDev\Toon\Shared;

use RobertGDev\Toon\Constants;

use function Safe\preg_match;

/**
 * Utilities for detecting and working with literal values (booleans, null, numbers).
 */
class LiteralUtils
{
    /**
     * Checks if a token is a boolean or null literal (true, false, null).
     */
    public static function isBooleanOrNullLiteral(string $token): bool
    {
        return in_array($token, [Constants::TRUE_LITERAL, Constants::FALSE_LITERAL, Constants::NULL_LITERAL], true);
    }

    /**
     * Checks if a token represents a valid numeric literal.
     * Rejects numbers with leading zeros (except "0" itself or decimals like "0.5").
     */
    public static function isNumericLiteral(string $token): bool
    {
        if ($token === '') {
            return false;
        }

        // Must not have leading zeros (except for "0" itself or decimals like "0.5")
        if (strlen($token) > 1 && $token[0] === '0' && $token[1] !== '.') {
            return false;
        }

        // Check if it's a valid number
        if (!is_numeric($token)) {
            return false;
        }

        $num = (float) $token;
        return is_finite($num);
    }

    /**
     * Checks if a string looks like a number (for quoting decisions).
     * Matches numbers like 42, -3.14, 1e-6, 05, etc.
     */
    public static function isNumericLike(string $value): bool
    {
        // Match standard numbers: 42, -3.14, 1e-6, etc.
        if (preg_match('/^-?\d+(?:\.\d+)?(?:e[+-]?\d+)?$/i', $value) === 1) {
            return true;
        }

        // Match numbers with leading zeros: 05, 007, etc.
        if (preg_match('/^0\d+$/', $value) === 1) {
            return true;
        }

        return false;
    }
}