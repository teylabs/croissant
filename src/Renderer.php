<?php

namespace Tey\Croissant;

/** Turns a Croissant document into PDF bytes. One adapter per engine; mPDF first. */
interface Renderer
{
    public function render(Document $document): string;

    public function engine(): string;

    public function version(): string;
}
