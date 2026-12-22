<?php

namespace Tey\Croissant\Nodes;

/** A paragraph (or a `div` line with `$block`) of plain text or spans, with an optional class (`small`, `muted`…). */
final readonly class Text implements Node
{
    /** @param string|list<Span> $content */
    public function __construct(public string|array $content, public string $class = '', public bool $block = false) {}
}
