# Croissant

Croissant composes PDF documents from plain PHP nodes and renders them with [mPDF](https://github.com/mpdf/mpdf). A template builds a tree of
nodes (text, headings, tables, columns, boxes kept on one page, photo grids) instead of writing HTML; the renderer turns that tree into the
HTML subset mPDF lays out reliably, with mPDF's workarounds kept inside the package.

- **Nothing is fetched.** No stream wrapper is allowed, so an image, stylesheet or `url()` pointing at the network in a document fetches
  nothing. Embed images as data URIs.
- **Text is escaped.** Every node's text is escaped by the serialiser; `Markup` is the one pass-through, for HTML you have already sanitised.
- **Any script prints.** A name in Chinese, Japanese, Korean, Thai and other scripts the document's face lacks is set in mPDF's font for that
  script instead of printing as empty boxes, and so is CJK punctuation (、, （）, 「」) beside Latin text.
- **Typed text stays typed.** mPDF's own fields (`{PAGENO}`, `{nb}`, `{nbpg}`, `{DATE …}`) in a document's text or slots print as written.
  Only `{page}` and `{pages}` in a header or footer slot become the page number and count.

**Emoji don't print yet.** mPDF has no colour-emoji font, so an emoji prints as an empty box. Strip or replace emoji before rendering.

Status: 0.1, unreleased.

## Licence

Croissant's own code is MIT-licensed (see [LICENSE](LICENSE)). Its renderer, `MpdfRenderer`, depends on [mPDF](https://github.com/mpdf/mpdf),
which is licensed GPL-2.0-only; Composer installs it as a separate package under that licence. If you distribute software that includes
mPDF, the GPL's terms apply to that distribution.

## Install

Croissant needs PHP 8.3+ and `mpdf/mpdf` ^8.3 (with `ext-gd` and `ext-mbstring`). Until it is on Packagist, require it from this repository:

```json
{
    "repositories": [{"type": "vcs", "url": "https://github.com/teylabs/croissant"}],
    "require": {"tey/croissant": "^0.1@dev"}
}
```

## Build a document

```php
use Tey\Croissant\DocumentBuilder;
use Tey\Croissant\Nodes\{Heading, Table, Cell, Text};
use Tey\Croissant\Renderers\MpdfRenderer;

$document = DocumentBuilder::make('Board minutes')
    ->page('Letter', 'P', margin: 15)
    ->footer(['left' => 'Board minutes', 'right' => 'Page {page} of {pages}'])
    ->add(
        new Heading('Board minutes', 1),
        new Text('Called to order at 7:02 pm.'),
        new Table(['Item', new Cell('Votes', numeric: true)], [['Budget', new Cell('5', numeric: true)]]),
    )
    ->build();

$pdf = (new MpdfRenderer)->render($document); // PDF bytes
```

A document can also be a class implementing `Tey\Croissant\Document` (`title()`, `body()`, `css()`, `options()`).

In Laravel, bind the renderer once and inject `Tey\Croissant\Renderer` where you render:

```php
$this->app->bind(\Tey\Croissant\Renderer::class, \Tey\Croissant\Renderers\MpdfRenderer::class);
```

mPDF's scratch folder is `storage/framework/mpdf` in a Laravel app and a `croissant` folder in the system temp directory elsewhere; pass
another to `new MpdfRenderer($tempDir)`.

## Your typeface

Croissant ships no faces of its own. A `Theme` names a family and its TTF files in one folder; the faces are subset into the PDF:

```php
use Tey\Croissant\Theme;

$theme = new Theme('inter', resource_path('fonts/inter'), [
    'R' => 'Inter-Regular.ttf', 'B' => 'Inter-Bold.ttf', 'I' => 'Inter-Italic.ttf', 'BI' => 'Inter-BoldItalic.ttf',
]);

DocumentBuilder::make('Report')->theme($theme);
```

Pick a family name mPDF does not already use (`serif`, `sans` and `mono` are taken).

## Nodes

| Node | What it prints |
| ---- | -------------- |
| `Text`, `Span` | A paragraph or line; spans add a class (`Span::strong()` for bold) or a line break. |
| `Heading` | `h1` to `h6`. |
| `Items` | A bulleted list of plain lines. |
| `Pairs` | Label and value rows. |
| `Table`, `Cell` | A data table whose head repeats on each page; numeric cells right-align. |
| `Columns`, `Column` | Side-by-side columns in percent widths, each with its own class and vertical alignment. |
| `Box` | A block kept on one page, styled as a box. |
| `PhotoGrid`, `Image` | Embedded images, in rows with captions. |
| `PageBreak` | A new page. |
| `Markup` | Already-safe HTML, not escaped. |

## Testing your documents

`composer test` runs the package's tests. The page-text tests read the PDF with poppler's `pdftotext` and skip without it.

Under Pest's test impact analysis, PHP's `file://` wrapper is replaced while a test's edges are recorded, and mPDF's single `fread` of a
font table then comes back short (mpdf/mpdf#2247), which breaks embedding a theme's face. Render such a test with the native wrapper
restored for the call, then put the recording wrapper back.
