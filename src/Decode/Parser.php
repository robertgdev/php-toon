<?php

namespace RobertGDev\Toon\Decode;

use RobertGDev\Toon\Constants;
use RobertGDev\Toon\Types\DecodeOptions;
use RobertGDev\Toon\Shared\StringUtils;

use function Safe\preg_match;

class Parser
{
    public static function decodeValueFromLines(Cursor $cursor, DecodeOptions $options): mixed
    {
        $first = $cursor->peek();
        if ($first === null) {
            throw new \RuntimeException('No content to decode');
        }

        // Check for root array
        if (self::isArrayHeaderAfterHyphen($first['content'])) {
            $headerInfo = self::parseArrayHeaderLine($first['content'], Constants::DEFAULT_DELIMITER);
            if ($headerInfo !== null) {
                $cursor->advance();
                return self::decodeArrayFromHeader(
                    $headerInfo['header'],
                    $headerInfo['inlineValues'],
                    $cursor,
                    0,
                    $options
                );
            }
        }

        // Check for single primitive value
        if ($cursor->getLength() === 1 && !self::isKeyValueLine($first)) {
            return self::parsePrimitiveToken(trim($first['content']));
        }

        // Default to object
        return self::decodeObject($cursor, 0, $options);
    }

    /** @param array{raw: string, depth: int, indent: int, content: string, lineNumber: int} $line */
    private static function isKeyValueLine(array $line): bool
    {
        $content = $line['content'];

        if (str_starts_with($content, '"')) {
            $closingQuoteIndex = StringUtils::findClosingQuote($content, 0);
            if ($closingQuoteIndex === -1) {
                return false;
            }
            return $closingQuoteIndex + 1 < strlen($content) && $content[$closingQuoteIndex + 1] === Constants::COLON;
        }

        return str_contains($content, Constants::COLON);
    }

    /** @return array<string, mixed> */
    private static function decodeObject(Cursor $cursor, int $baseDepth, DecodeOptions $options): array
    {
        $obj = [];

        while (!$cursor->atEnd()) {
            $line = $cursor->peek();
            if ($line === null || $line['depth'] < $baseDepth) {
                break;
            }

            if ($line['depth'] === $baseDepth) {
                $pair = self::decodeKeyValuePair($line, $cursor, $baseDepth, $options);
                $obj[key($pair)] = current($pair);
            } else {
                break;
            }
        }

        return $obj;
    }

    /**
     * @param array{raw: string, depth: int, indent: int, content: string, lineNumber: int} $line
     * @return array<string, mixed>
     */
    private static function decodeKeyValuePair(array $line, Cursor $cursor, int $baseDepth, DecodeOptions $options): array
    {
        $cursor->advance();
        $result = self::decodeKeyValue($line['content'], $cursor, $baseDepth, $options);
        return [$result['key'] => $result['value']];
    }

    /** @return array{key: string, value: mixed, followDepth: int} */
    private static function decodeKeyValue(string $content, Cursor $cursor, int $baseDepth, DecodeOptions $options): array
    {
        // Check for array header first
        $arrayHeader = self::parseArrayHeaderLine($content, Constants::DEFAULT_DELIMITER);
        if ($arrayHeader !== null && isset($arrayHeader['header']['key'])) {
            $value = self::decodeArrayFromHeader(
                $arrayHeader['header'],
                $arrayHeader['inlineValues'],
                $cursor,
                $baseDepth,
                $options
            );
            return [
                'key' => $arrayHeader['header']['key'],
                'value' => $value,
                'followDepth' => $baseDepth + 1,
            ];
        }

        // Regular key-value pair
        $keyResult = self::parseKeyToken($content, 0);
        $key = $keyResult['key'];
        $end = $keyResult['end'];
        $rest = trim(substr($content, $end));

        // No value after colon
        if ($rest === '') {
            $nextLine = $cursor->peek();
            if ($nextLine !== null && $nextLine['depth'] > $baseDepth) {
                $nested = self::decodeObject($cursor, $baseDepth + 1, $options);
                return ['key' => $key, 'value' => $nested, 'followDepth' => $baseDepth + 1];
            }
            return ['key' => $key, 'value' => [], 'followDepth' => $baseDepth + 1];
        }

        // Inline primitive value
        $value = self::parsePrimitiveToken($rest);
        return ['key' => $key, 'value' => $value, 'followDepth' => $baseDepth + 1];
    }

    /**
     * @param array{key: ?string, length: int, delimiter: string, fields: ?array<string>} $header
     * @return array<mixed>
     */
    private static function decodeArrayFromHeader(array $header, ?string $inlineValues, Cursor $cursor, int $baseDepth, DecodeOptions $options): array
    {
        // Inline primitive array
        if ($inlineValues !== null) {
            return self::decodeInlinePrimitiveArray($header, $inlineValues, $options);
        }

        // Tabular array
        if (isset($header['fields']) && !empty($header['fields'])) {
            return self::decodeTabularArray($header, $cursor, $baseDepth, $options);
        }

        // List array
        return self::decodeListArray($header, $cursor, $baseDepth, $options);
    }

    /**
     * @param array{key: ?string, length: int, delimiter: string, fields: ?array<string>} $header
     * @return array<mixed>
     */
    private static function decodeInlinePrimitiveArray(array $header, string $inlineValues, DecodeOptions $options): array
    {
        if (trim($inlineValues) === '') {
            self::assertExpectedCount(0, $header['length'], 'inline array items', $options);
            return [];
        }

        $values = self::parseDelimitedValues($inlineValues, $header['delimiter']);
        $primitives = self::mapRowValuesToPrimitives($values);

        self::assertExpectedCount(count($primitives), $header['length'], 'inline array items', $options);

        return $primitives;
    }

    /**
     * @param array{key: ?string, length: int, delimiter: string, fields: ?array<string>} $header
     * @return array<mixed>
     */
    private static function decodeListArray(array $header, Cursor $cursor, int $baseDepth, DecodeOptions $options): array
    {
        $items = [];
        $itemDepth = $baseDepth + 1;
        $startLine = null;
        $endLine = null;

        while (!$cursor->atEnd() && count($items) < $header['length']) {
            $line = $cursor->peek();
            if ($line === null || $line['depth'] < $itemDepth) {
                break;
            }

            if ($line['depth'] === $itemDepth && str_starts_with($line['content'], Constants::LIST_ITEM_PREFIX)) {
                if ($startLine === null) {
                    $startLine = $line['lineNumber'];
                }
                $endLine = $line['lineNumber'];

                $item = self::decodeListItem($cursor, $itemDepth, $header['delimiter'], $options);
                $items[] = $item;

                $currentLine = $cursor->current();
                if ($currentLine !== null) {
                    $endLine = $currentLine['lineNumber'];
                }
            } else {
                break;
            }
        }

        self::assertExpectedCount(count($items), $header['length'], 'list array items', $options);

        if ($options->strict && $startLine !== null && $endLine !== null) {
            self::validateNoBlankLinesInRange($startLine, $endLine, $cursor->getBlankLines(), 'list array');
        }

        // In strict mode, check for extra items
        if ($options->strict) {
            self::validateNoExtraListItems($cursor, $itemDepth, $header['length']);
        }

        return $items;
    }

    /**
     * @param array{key: ?string, length: int, delimiter: string, fields: ?array<string>} $header
     * @return array<mixed>
     */
    private static function decodeTabularArray(array $header, Cursor $cursor, int $baseDepth, DecodeOptions $options): array
    {
        if ($header['fields'] === null || empty($header['fields'])) {
            throw new \RuntimeException('Tabular array requires fields to be specified');
        }
        
        $objects = [];
        $rowDepth = $baseDepth + 1;
        $startLine = null;
        $endLine = null;

        while (!$cursor->atEnd() && count($objects) < $header['length']) {
            $line = $cursor->peek();
            if ($line === null || $line['depth'] < $rowDepth) {
                break;
            }

            if ($line['depth'] === $rowDepth) {
                if ($startLine === null) {
                    $startLine = $line['lineNumber'];
                }
                $endLine = $line['lineNumber'];

                $cursor->advance();
                $values = self::parseDelimitedValues($line['content'], $header['delimiter']);
                self::assertExpectedCount(count($values), count($header['fields']), 'tabular row values', $options);

                $primitives = self::mapRowValuesToPrimitives($values);
                $obj = [];

                foreach ($header['fields'] as $i => $field) {
                    $obj[$field] = $primitives[$i];
                }

                $objects[] = $obj;
            } else {
                break;
            }
        }

        self::assertExpectedCount(count($objects), $header['length'], 'tabular rows', $options);

        if ($options->strict && $startLine !== null && $endLine !== null) {
            self::validateNoBlankLinesInRange($startLine, $endLine, $cursor->getBlankLines(), 'tabular array');
        }

        // In strict mode, check for extra rows
        if ($options->strict) {
            self::validateNoExtraTabularRows($cursor, $rowDepth, $header);
        }

        return $objects;
    }

    private static function decodeListItem(Cursor $cursor, int $baseDepth, string $activeDelimiter, DecodeOptions $options): mixed
    {
        $line = $cursor->next();
        if ($line === null) {
            throw new \RuntimeException('Expected list item');
        }

        $afterHyphen = substr($line['content'], strlen(Constants::LIST_ITEM_PREFIX));

        // Check for array header after hyphen
        if (self::isArrayHeaderAfterHyphen($afterHyphen)) {
            $arrayHeader = self::parseArrayHeaderLine($afterHyphen, Constants::DEFAULT_DELIMITER);
            if ($arrayHeader !== null) {
                return self::decodeArrayFromHeader(
                    $arrayHeader['header'],
                    $arrayHeader['inlineValues'],
                    $cursor,
                    $baseDepth,
                    $options
                );
            }
        }

        // Check for object first field after hyphen
        if (self::isObjectFirstFieldAfterHyphen($afterHyphen)) {
            return self::decodeObjectFromListItem($line, $cursor, $baseDepth, $options);
        }

        // Primitive value
        return self::parsePrimitiveToken($afterHyphen);
    }

    /**
     * @param array{raw: string, depth: int, indent: int, content: string, lineNumber: int} $firstLine
     * @return array<string, mixed>
     */
    private static function decodeObjectFromListItem(array $firstLine, Cursor $cursor, int $baseDepth, DecodeOptions $options): array
    {
        $afterHyphen = substr($firstLine['content'], strlen(Constants::LIST_ITEM_PREFIX));
        $result = self::decodeKeyValue($afterHyphen, $cursor, $baseDepth, $options);

        $obj = [$result['key'] => $result['value']];
        $followDepth = $result['followDepth'];

        while (!$cursor->atEnd()) {
            $line = $cursor->peek();
            if ($line === null || $line['depth'] < $followDepth) {
                break;
            }

            if ($line['depth'] === $followDepth && !str_starts_with($line['content'], Constants::LIST_ITEM_PREFIX)) {
                $pair = self::decodeKeyValuePair($line, $cursor, $followDepth, $options);
                $obj[key($pair)] = current($pair);
            } else {
                break;
            }
        }

        return $obj;
    }

    public static function parsePrimitiveToken(string $token): mixed
    {
        $token = trim($token);

        if ($token === Constants::NULL_LITERAL) {
            return null;
        }

        if ($token === Constants::TRUE_LITERAL) {
            return true;
        }

        if ($token === Constants::FALSE_LITERAL) {
            return false;
        }

        // Check for quoted string
        if (str_starts_with($token, '"')) {
            return self::parseQuotedString($token);
        }

        // Try to parse as number
        if (is_numeric($token) && !str_starts_with($token, '0') || $token === '0') {
            if (str_contains($token, '.') || str_contains($token, 'e') || str_contains($token, 'E')) {
                return (float) $token;
            }
            return (int) $token;
        }

        // Return as string
        return $token;
    }

    private static function parseQuotedString(string $token): string
    {
        if (!str_starts_with($token, '"')) {
            throw new \RuntimeException('Expected quoted string');
        }

        $closingQuoteIndex = StringUtils::findClosingQuote($token, 0);
        if ($closingQuoteIndex === -1) {
            throw new \RuntimeException('Unterminated quoted string');
        }

        $content = substr($token, 1, $closingQuoteIndex - 1);
        return StringUtils::unescape($content);
    }

    /** @return array{key: string, end: int} */
    public static function parseKeyToken(string $content, int $start): array
    {
        if ($content[$start] === '"') {
            $closingQuoteIndex = StringUtils::findClosingQuote($content, $start);
            if ($closingQuoteIndex === -1) {
                throw new \RuntimeException('Unterminated quoted key');
            }
            $key = StringUtils::unescape(substr($content, $start + 1, $closingQuoteIndex - $start - 1));
            $colonPos = $closingQuoteIndex + 1;

            if ($colonPos >= strlen($content) || $content[$colonPos] !== Constants::COLON) {
                throw new \RuntimeException('Expected colon after key');
            }

            return ['key' => $key, 'end' => $colonPos + 1];
        }

        $colonPos = strpos($content, Constants::COLON, $start);
        if ($colonPos === false) {
            throw new \RuntimeException('Expected colon in key-value pair');
        }

        $key = trim(substr($content, $start, $colonPos - $start));
        return ['key' => $key, 'end' => $colonPos + 1];
    }

    /** @return ?array{header: array{key: ?string, length: int, delimiter: string, fields: ?array<string>}, inlineValues: ?string} */
    public static function parseArrayHeaderLine(string $content, string $defaultDelimiter): ?array
    {
        $pattern = '/^(?:([^[\]]+?))?\[(?:#)?(\d+)([^\]]*?)\](?:\{([^}]+)\})?:\s*(.*)$/';

        if (preg_match($pattern, $content, $matches) === 0) {
            return null;
        }

        $key = isset($matches[1]) && $matches[1] !== '' ? trim($matches[1]) : null;
        $length = (int) $matches[2];
        $delimiterInBracket = isset($matches[3]) ? $matches[3] : '';
        $fieldsStr = isset($matches[4]) ? $matches[4] : '';
        $inlineValues = isset($matches[5]) && $matches[5] !== '' ? $matches[5] : null;

        $delimiter = $delimiterInBracket !== '' ? $delimiterInBracket : $defaultDelimiter;

        $fields = null;
        if ($fieldsStr !== '') {
            $fields = self::parseDelimitedValues($fieldsStr, $delimiter);
            $fields = array_map(fn($f) => self::parseFieldName($f), $fields);
        }

        $fields = $fields !== null ? $fields : null;

        return [
            'header' => [
                'key' => $key,
                'length' => $length,
                'delimiter' => $delimiter,
                'fields' => $fields,
            ],
            'inlineValues' => $inlineValues,
        ];
    }

    private static function parseFieldName(string $field): string
    {
        $field = trim($field);
        if (str_starts_with($field, '"')) {
            return self::parseQuotedString($field);
        }
        return $field;
    }

    /** @return string[] */
    public static function parseDelimitedValues(string $line, string $delimiter): array
    {
        $values = [];
        $current = '';
        $inQuote = false;
        $i = 0;

        while ($i < strlen($line)) {
            $char = $line[$i];

            if ($char === '"' && ($i === 0 || $line[$i - 1] !== '\\')) {
                $inQuote = !$inQuote;
                $current .= $char;
            } elseif ($char === $delimiter && !$inQuote) {
                $values[] = trim($current);
                $current = '';
            } else {
                $current .= $char;
            }

            $i++;
        }

        if ($current !== '') {
            $values[] = trim($current);
        }

        return $values;
    }

    /**
     * @param array<string> $values
     * @return array<mixed>
     */
    private static function mapRowValuesToPrimitives(array $values): array
    {
        return array_map(fn($v) => self::parsePrimitiveToken($v), $values);
    }

    private static function isArrayHeaderAfterHyphen(string $content): bool
    {
        return preg_match('/^\[(?:#)?\d+/', $content) === 1;
    }

    private static function isObjectFirstFieldAfterHyphen(string $content): bool
    {
        return str_contains($content, Constants::COLON);
    }

    private static function assertExpectedCount(int $actual, int $expected, string $context, DecodeOptions $options): void
    {
        if ($options->strict && $actual !== $expected) {
            throw new \RuntimeException("Expected {$expected} {$context}, but found {$actual}");
        }
    }

    private static function validateNoExtraListItems(Cursor $cursor, int $itemDepth, int $expectedCount): void
    {
        if ($cursor->atEnd()) {
            return;
        }

        $nextLine = $cursor->peek();
        if ($nextLine !== null && $nextLine['depth'] === $itemDepth && str_starts_with($nextLine['content'], Constants::LIST_ITEM_PREFIX)) {
            throw new \RuntimeException("Expected {$expectedCount} list array items, but found more");
        }
    }

    /** @param array{key: ?string, length: int, delimiter: string, fields: ?array<string>} $header */
    private static function validateNoExtraTabularRows(Cursor $cursor, int $rowDepth, array $header): void
    {
        if ($cursor->atEnd()) {
            return;
        }

        $nextLine = $cursor->peek();
        if ($nextLine !== null
            && $nextLine['depth'] === $rowDepth
            && !str_starts_with($nextLine['content'], Constants::LIST_ITEM_PREFIX)
            && self::isDataRow($nextLine['content'], $header['delimiter'])) {
            throw new \RuntimeException("Expected {$header['length']} tabular rows, but found more");
        }
    }

    private static function isDataRow(string $content, string $delimiter): bool
    {
        $colonPos = strpos($content, Constants::COLON);
        $delimiterPos = strpos($content, $delimiter);

        // No colon = definitely a data row
        if ($colonPos === false) {
            return true;
        }

        // Has delimiter and it comes before colon = data row
        if ($delimiterPos !== false && $delimiterPos < $colonPos) {
            return true;
        }

        // Colon before delimiter or no delimiter = key-value pair
        return false;
    }

    /** @param array<array{lineNumber: int, indent: int, depth: int}> $blankLines */
    private static function validateNoBlankLinesInRange(int $startLine, int $endLine, array $blankLines, string $context): void
    {
        foreach ($blankLines as $blank) {
            if ($blank['lineNumber'] > $startLine && $blank['lineNumber'] < $endLine) {
                throw new \RuntimeException("Blank line found inside {$context} at line {$blank['lineNumber']}");
            }
        }
    }
}