<?php

namespace Tey\Croissant;

/**
 * The Croissant document contract: a document is a tree of nodes
 * (images as data URIs, nothing fetched) plus its print options; renderers serialise the nodes for their engine and turn them into bytes.
 */
interface Document
{
    public function title(): string;

    /** @return list<Nodes\Node> the body, top to bottom (PageBreak between pages) */
    public function body(): array;

    public function css(): string;

    /**
     * Print options. Running regions are slots: `footer` and `header` are `{left?, center?, right?}` (escaped HTML snippets) where
     * `{page}` and `{pages}` become the page number and count; `first_header` replaces the header on page 1 only (e.g. a logo band).
     * A plain string footer is still accepted as raw mPDF footer HTML. `theme` embeds the document's typeface (default: the engine's).
     *
     * @return array{format: string, orientation: string, margin: int, footer: string|array{left?: string, center?: string, right?: string}, header?: array{left?: string, center?: string, right?: string}|null, first_header?: array{left?: string, center?: string, right?: string}|null, watermark?: ?string, theme?: Theme|null}
     */
    public function options(): array;
}
