<?php

namespace Tey\Croissant\Nodes;

final readonly class Heading implements Node
{
    public function __construct(public string $text, public int $level = 2, public string $class = '') {}
}
