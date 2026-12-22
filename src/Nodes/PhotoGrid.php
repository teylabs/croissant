<?php

namespace Tey\Croissant\Nodes;

/**
 * Images in rows of `columns`, each with an optional caption under it. `flush` starts every row at the left edge: each row keeps all its
 * column cells (a short row is padded with empty ones) so a lone photo keeps its column's width instead of centring across the row.
 */
final readonly class PhotoGrid implements Node
{
    /** @param list<array{image: Image, caption?: string}> $photos */
    public function __construct(public array $photos, public int $columns = 2, public bool $flush = false) {}
}
