<?php

namespace Tey\Croissant;

/**
 * A document's typeface, embedded in the PDF (subset to the glyphs used): a family name and its four faces as TTF files in one folder.
 * The app decides which faces; Croissant ships none of its own. Text in a script the face lacks (Chinese, Japanese, Korean…) falls back
 * to the engine's font for that script.
 */
final class Theme
{
    /** @param array{R: string, B?: string, I?: string, BI?: string} $faces file names inside `$directory` */
    public function __construct(public readonly string $family, public readonly string $directory, public readonly array $faces) {}
}
