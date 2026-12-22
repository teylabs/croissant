<?php

namespace Tey\Croissant\Nodes;

/** A table cell: plain text, or nodes; `numeric` right-aligns it. */
final readonly class Cell implements Node
{
    /** @param string|list<Node> $content */
    public function __construct(public string|array $content, public string $class = '', public int $span = 1, public bool $numeric = false) {}
}
