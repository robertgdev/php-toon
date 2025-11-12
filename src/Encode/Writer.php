<?php

namespace RobertGDev\Toon\Encode;

use RobertGDev\Toon\Constants;

class Writer
{
    /** @var string[] */
    private array $lines = [];
    private int $indentSize;

    public function __construct(int $indentSize)
    {
        $this->indentSize = $indentSize;
    }

    public function push(int $depth, string $content): void
    {
        $indent = str_repeat(' ', $depth * $this->indentSize);
        $this->lines[] = $indent . $content;
    }

    public function pushListItem(int $depth, string $content): void
    {
        $indent = str_repeat(' ', $depth * $this->indentSize);
        $this->lines[] = $indent . Constants::LIST_ITEM_PREFIX . $content;
    }

    public function toString(): string
    {
        return implode("\n", $this->lines);
    }
}