<?php

namespace Tey\Croissant\Nodes;

/** Inline text with an optional style class (`strong` for bold); part of a Text. `break` ends the line after it. */
final readonly class Span implements Node
{
    public function __construct(public string $text, public string $class = '', public bool $break = false) {}

    public static function strong(string $text): self
    {
        return new self($text, 'strong');
    }
}
