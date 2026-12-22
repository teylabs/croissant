<?php

namespace Tey\Croissant\Nodes;

/** Side-by-side columns (percent widths, top-aligned), with a gutter between them. Engines without flex/grid get a table. */
final readonly class Columns implements Node
{
    /** @param list<Column> $columns */
    public function __construct(public array $columns, public int $gutter = 4, public string $class = '') {}
}
