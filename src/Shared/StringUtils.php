<?php

namespace RobertGDev\Toon\Shared;

use function Safe\preg_match;

/**
 * String utilities for escaping, unescaping, and parsing quoted strings.
 */
class StringUtils
{
    /**
     * Escapes special characters in a string for encoding.
     * Handles backslashes, quotes, newlines, carriage returns, and tabs.
     */
    public static function escape(string $value): string
    {
        $replacements = [
            '\\' => '\\\\',
            '"' => '\\"',
            "\n" => '\\n',
            "\r" => '\\r',
            "\t" => '\\t',
        ];

        return strtr($value, $replacements);
    }

    /**
     * Unescapes a string by processing escape sequences.
     * Handles \n, \t, \r, \\, and \" escape sequences.
     */
    public static function unescape(string $str): string
    {
        $result = '';
        $i = 0;

        while ($i < strlen($str)) {
            if ($str[$i] === '\\') {
                if ($i + 1 >= strlen($str)) {
                    throw new \RuntimeException('Invalid escape sequence: backslash at end of string');
                }

                $next = $str[$i + 1];
                
                if ($next === 'n') {
                    $result .= "\n";
                    $i += 2;
                    continue;
                }
                
                if ($next === 't') {
                    $result .= "\t";
                    $i += 2;
                    continue;
                }
                
                if ($next === 'r') {
                    $result .= "\r";
                    $i += 2;
                    continue;
                }
                
                if ($next === '\\') {
                    $result .= '\\';
                    $i += 2;
                    continue;
                }
                
                if ($next === '"') {
                    $result .= '"';
                    $i += 2;
                    continue;
                }

                throw new \RuntimeException("Invalid escape sequence: \\{$next}");
            }

            $result .= $str[$i];
            $i++;
        }

        return $result;
    }

    /**
     * Finds the index of the closing double quote in a string, accounting for escape sequences.
     *
     * @param string $str The string to search in
     * @param int $start The index of the opening quote
     * @return int The index of the closing quote, or -1 if not found
     */
    public static function findClosingQuote(string $str, int $start): int
    {
        $i = $start + 1;
        while ($i < strlen($str)) {
            if ($str[$i] === '\\' && $i + 1 < strlen($str)) {
                // Skip escaped character
                $i += 2;
                continue;
            }
            if ($str[$i] === '"') {
                return $i;
            }
            $i++;
        }
        return -1; // Not found
    }

    /**
     * Check if string has control characters that need escaping.
     */
    public static function hasControlChars(string $value): bool
    {
        return preg_match('/[\x00-\x1F\x7F\\\\"]/', $value) === 1;
    }
}