<?php

namespace Tey\Croissant\Nodes;

/** A bulleted list of plain lines. */
final readonly class Items implements Node
{
    /** @param list<string> $items */
    public function __construct(public array $items) {}
}
