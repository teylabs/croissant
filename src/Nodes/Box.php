<?php

namespace Tey\Croissant\Nodes;

/**
 * A block kept on one page (`keepTogether`) and/or styled as a box: the class lands on the cell itself, where the engine keeps borders,
 * padding and type (mPDF drops block styles inside cells). A heading followed by its content in one Box never orphans.
 */
final readonly class Box implements Node
{
    /** @param list<Node> $nodes */
    public function __construct(public array $nodes, public string $class = '', public bool $keepTogether = true, public string $align = 'left') {}
}
