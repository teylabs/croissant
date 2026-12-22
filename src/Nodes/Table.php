<?php

namespace Tey\Croissant\Nodes;

/**
 * A data table. The head is emitted as `<thead>`, so it repeats when the table runs onto the next page. A row is a list of cells, or
 * `['class' => 'total', 'cells' => [...]]`; plain strings become cells.
 */
final readonly class Table implements Node
{
    /**
     * @param  list<string|Cell>  $head
     * @param  list<list<string|Cell>|array{class: string, cells: list<string|Cell>}>  $rows
     */
    public function __construct(public array $head, public array $rows, public string $class = 'grid', public ?string $empty = null) {}
}
