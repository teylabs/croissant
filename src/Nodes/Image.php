<?php

namespace Tey\Croissant\Nodes;

/** An embedded image (a data URI, nothing fetched); `null` prints the alt text as unavailable. Prepare (crop, compress) before embedding. */
final readonly class Image implements Node
{
    public function __construct(public ?string $src, public string $alt, public string $style = 'width: 100%') {}
}
