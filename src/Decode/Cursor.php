<?php

namespace RobertGDev\Toon\Decode;

class Cursor
{
    private array $lines;
    private array $blankLines;
    private int $position = 0;

    public function __construct(array $lines, array $blankLines)
    {
        $this->lines = $lines;
        $this->blankLines = $blankLines;
    }

    public function peek(): ?array
    {
        return $this->lines[$this->position] ?? null;
    }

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

    public function getBlankLines(): array
    {
        return $this->blankLines;
    }
}