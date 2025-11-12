<?php

namespace RobertGDev\Toon\Decode;

class Cursor
{
    /** @var array<array{raw: string, depth: int, indent: int, content: string, lineNumber: int}> */
    private array $lines;
    /** @var array<array{lineNumber: int, indent: int, depth: int}> */
    private array $blankLines;
    private int $position = 0;

    /**
     * @param array<array{raw: string, depth: int, indent: int, content: string, lineNumber: int}> $lines
     * @param array<array{lineNumber: int, indent: int, depth: int}> $blankLines
     */
    public function __construct(array $lines, array $blankLines)
    {
        $this->lines = $lines;
        $this->blankLines = $blankLines;
    }

    /** @return ?array{raw: string, depth: int, indent: int, content: string, lineNumber: int} */
    public function peek(): ?array
    {
        return $this->lines[$this->position] ?? null;
    }

    /** @return ?array{raw: string, depth: int, indent: int, content: string, lineNumber: int} */
    public function next(): ?array
    {
        $line = $this->peek();
        if ($line !== null) {
            $this->position++;
        }
        return $line;
    }

    public function advance(): void
    {
        $this->position++;
    }

    /** @return ?array{raw: string, depth: int, indent: int, content: string, lineNumber: int} */
    public function current(): ?array
    {
        $pos = $this->position - 1;
        return $this->lines[$pos] ?? null;
    }

    public function atEnd(): bool
    {
        return $this->position >= count($this->lines);
    }

    public function getLength(): int
    {
        return count($this->lines);
    }

    /** @return array<array{lineNumber: int, indent: int, depth: int}> */
    public function getBlankLines(): array
    {
        return $this->blankLines;
    }
}