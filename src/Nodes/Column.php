<?php

namespace Tey\Croissant\Nodes;

final readonly class Column implements Node
{
    /** @param list<Node> $nodes  `$class` styles the column's cell (a border drawn there spans the row's full height); `$valign` places its content. */
    public function __construct(public int $width, public array $nodes, public string $align = 'left', public string $class = '', public string $valign = 'top') {}
}
