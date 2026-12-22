<?php

namespace Tey\Croissant\Nodes;

/** Label/value rows (a definition table). */
final readonly class Pairs implements Node
{
    /** @param list<array{0: string, 1: string}> $rows */
    public function __construct(public array $rows, public string $class = 'pairs') {}
}
