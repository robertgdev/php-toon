<?php

namespace RobertGDev\Toon\Decode;

use RobertGDev\Toon\Types\DecodeOptions;

class Scanner
{
    /** @var array<array{raw: string, depth: int, indent: int, content: string, lineNumber: int}> */
    private array $lines = [];
    /** @var array<array{lineNumber: int, indent: int, depth: int}> */
    private array $blankLines = [];

    public function __construct(string $input, DecodeOptions $options)
    {
        $this->parseLines($input, $options);
    }

    public function getCursor(): Cursor
    {
        return new Cursor($this->lines, $this->blankLines);
    }

    private function parseLines(string $input, DecodeOptions $options): void
    {
        $rawLines = explode("\n", $input);
        $lineNumber = 1;

        foreach ($rawLines as $raw) {
            $trimmed = rtrim($raw);
            
            // Check for blank lines
            if (trim($trimmed) === '') {
                $indent = strlen($raw) - strlen(ltrim($raw));
                $depth = $indent === 0 ? 0 : (int) floor($indent / $options->indent);
                $this->blankLines[] = [
                    'lineNumber' => $lineNumber,
                    'indent' => $indent,
                    'depth' => $depth,
                ];
                $lineNumber++;
                continue;
            }

            // Calculate indentation
            $indent = strlen($raw) - strlen(ltrim($raw));
            
            // Validate indentation in strict mode
            if ($options->strict) {
                // Check for tabs
                if (str_contains(substr($raw, 0, $indent), "\t")) {
                    throw new \RuntimeException("Invalid indentation: tab characters are not allowed at line {$lineNumber}");
                }
                
                // Check if indent is a multiple of indent size
                if ($indent > 0 && $indent % $options->indent !== 0) {
                    throw new \RuntimeException("Invalid indentation: indentation must be an exact multiple of {$options->indent} spaces at line {$lineNumber}");
                }
            }

            $depth = $indent === 0 ? 0 : (int) floor($indent / $options->indent);
            $content = ltrim($raw);

            $this->lines[] = [
                'raw' => $raw,
                'depth' => $depth,
                'indent' => $indent,
                'content' => $content,
                'lineNumber' => $lineNumber,
            ];

            $lineNumber++;
        }
    }
}