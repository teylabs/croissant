<?php

use Tey\Croissant\Document;
use Tey\Croissant\DocumentBuilder;
use Tey\Croissant\Nodes\Node;
use Tey\Croissant\Renderers\MpdfRenderer;

/** Renders with a scratch folder inside the test tree, so a run leaves nothing elsewhere. */
function croissantRender(Document $document): string
{
    return (new MpdfRenderer(__DIR__.'/tmp'))->render($document);
}

/** @param list<Node> $nodes */
function croissantDocument(array $nodes, string $css = ''): Document
{
    return DocumentBuilder::make('Test')->add(...$nodes)->css($css)->build();
}

/** @return list<string> the base names of the fonts embedded in a PDF, subset prefixes dropped */
function croissantFonts(string $pdf): array
{
    preg_match_all('#/BaseFont /(?:[A-Z]{6}\+)?([^\s/\]>]+)#', $pdf, $matches);

    return array_values(array_unique($matches[1]));
}

/** @return list<string> the text of each page, read by poppler's pdftotext; the test is skipped where poppler is missing */
function croissantPages(string $pdf): array
{
    $pdftotext = trim((string) shell_exec('command -v pdftotext'));
    if ($pdftotext === '') {
        test()->markTestSkipped('pdftotext (poppler) is not installed; the rendered pages cannot be read here.');
    }
    $file = tempnam(sys_get_temp_dir(), 'croissant');
    file_put_contents($file, $pdf);
    try {
        return explode("\f", (string) shell_exec(escapeshellarg($pdftotext).' -enc UTF-8 -layout '.escapeshellarg($file).' -'));
    } finally {
        unlink($file);
    }
}
