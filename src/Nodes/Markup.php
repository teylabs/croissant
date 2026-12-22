<?php

namespace Tey\Croissant\Nodes;

/** Already-safe HTML from elsewhere (e.g. a sanitised email body). The only node that is not escaped: sanitise before wrapping. */
final readonly class Markup implements Node
{
    public function __construct(public string $html) {}
}
