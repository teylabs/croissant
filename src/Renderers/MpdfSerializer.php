<?php

namespace Tey\Croissant\Renderers;

use InvalidArgumentException;
use Tey\Croissant\Nodes\Box;
use Tey\Croissant\Nodes\Cell;
use Tey\Croissant\Nodes\Columns;
use Tey\Croissant\Nodes\Heading;
use Tey\Croissant\Nodes\Image;
use Tey\Croissant\Nodes\Items;
use Tey\Croissant\Nodes\Markup;
use Tey\Croissant\Nodes\Node;
use Tey\Croissant\Nodes\PageBreak;
use Tey\Croissant\Nodes\Pairs;
use Tey\Croissant\Nodes\PhotoGrid;
use Tey\Croissant\Nodes\Span;
use Tey\Croissant\Nodes\Table;
use Tey\Croissant\Nodes\Text;

/**
 * Serialises Croissant nodes to the HTML subset mPDF lays out reliably. The engine's workarounds live here, not in templates:
 * - layout (Columns, PhotoGrid) is tables: mPDF has no flex or grid and limited floats;
 * - Box puts its class on the cell and wraps in a one-cell table with page-break-inside: avoid, the only keep-together mPDF honours;
 * - tables emit `<thead>`, which mPDF repeats on each page.
 * All text is escaped; Markup is the one pass-through.
 */
final class MpdfSerializer
{
    /** @param Node|list<Node> $nodes */
    public static function html(Node|array $nodes): string
    {
        return implode('', array_map(self::node(...), $nodes instanceof Node ? [$nodes] : $nodes));
    }

    private static function node(Node $node): string
    {
        return match (true) {
            $node instanceof Text => self::text($node),
            $node instanceof Heading => '<h'.$node->level.self::cls($node->class).'>'.self::t($node->text).'</h'.$node->level.'>',
            $node instanceof Items => $node->items === [] ? '' : '<ul>'.implode('', array_map(fn (string $item): string => '<li>'.self::t($item).'</li>', $node->items)).'</ul>',
            $node instanceof Pairs => '<table'.self::cls($node->class === 'pairs' ? 'grid' : $node->class).'>'.implode('', array_map(fn (array $row): string => '<tr><th width="45%">'.self::t($row[0]).'</th><td>'.self::t($row[1]).'</td></tr>', $node->rows)).'</table>',
            $node instanceof Table => self::table($node),
            $node instanceof Columns => self::columns($node),
            // Kept together: a one-cell table (mPDF's only reliable keep-together), styles on the cell. Otherwise a plain block, which
            // keeps its children's block styles (headings' rules and spacing) that mPDF drops inside cells.
            $node instanceof Box => $node->keepTogether
                ? '<table width="100%" style="page-break-inside: avoid"><tr><td'.self::cls($node->class).($node->align !== 'left' ? ' align="'.$node->align.'"' : '').'>'.self::html($node->nodes).'</td></tr></table>'
                : '<div'.self::cls($node->class).($node->align !== 'left' ? ' style="text-align: '.$node->align.'"' : '').'>'.self::html($node->nodes).'</div>',
            $node instanceof PageBreak => '<pagebreak />',
            $node instanceof Image => self::image($node),
            $node instanceof PhotoGrid => self::grid($node),
            $node instanceof Markup => self::markup($node->html),
            $node instanceof Span => self::span($node),
            default => throw new InvalidArgumentException('Unknown Croissant node '.$node::class),
        };
    }

    private static function text(Text $text): string
    {
        $inner = is_string($text->content) ? self::t($text->content) : implode('', array_map(self::span(...), $text->content));
        $tag = $text->block ? 'div' : 'p';

        return '<'.$tag.self::cls($text->class).'>'.$inner.'</'.$tag.'>';
    }

    private static function span(Span $span): string
    {
        $text = self::t($span->text);
        $html = match ($span->class) {
            '' => $text,
            'strong' => '<b>'.$text.'</b>',
            default => '<span class="'.self::e($span->class).'">'.$text.'</span>',
        };

        return $html.($span->break ? '<br />' : '');
    }

    private static function table(Table $table): string
    {
        $width = count($table->head) ?: max(1, ...array_map(fn ($row): int => count($row['cells'] ?? $row), $table->rows ?: [[]]));
        $head = $table->head === [] ? '' : '<thead><tr>'.implode('', array_map(fn ($cell): string => self::cell($cell, 'th'), $table->head)).'</tr></thead>';
        $rows = $table->rows === [] && $table->empty !== null
            ? '<tr><td colspan="'.$width.'" class="muted">'.self::t($table->empty).'</td></tr>'
            : implode('', array_map(fn (array $row): string => '<tr'.self::cls($row['class'] ?? '').'>'.implode('', array_map(fn ($cell): string => self::cell($cell, 'td'), $row['cells'] ?? $row)).'</tr>', $table->rows));

        return '<table width="100%"'.self::cls($table->class).'>'.$head.'<tbody>'.$rows.'</tbody></table>';
    }

    private static function cell(string|Cell $cell, string $tag): string
    {
        $cell = is_string($cell) ? new Cell($cell) : $cell;
        $class = trim($cell->class.($cell->numeric ? ' num' : ''));
        $content = is_string($cell->content) ? self::t($cell->content) : self::html($cell->content);

        return '<'.$tag.self::cls($class).($cell->span > 1 ? ' colspan="'.$cell->span.'"' : '').'>'.$content.'</'.$tag.'>';
    }

    private static function columns(Columns $columns): string
    {
        $cells = [];
        foreach ($columns->columns as $index => $column) {
            if ($index > 0 && $columns->gutter > 0) {
                $cells[] = '<td width="'.$columns->gutter.'%"></td>';
            }
            $cells[] = '<td width="'.$column->width.'%" valign="'.self::e($column->valign).'"'.self::cls($column->class).($column->align !== 'left' ? ' align="'.$column->align.'"' : '').'>'.self::html($column->nodes).'</td>';
        }

        return '<table width="100%"'.self::cls($columns->class).'><tr>'.implode('', $cells).'</tr></table>';
    }

    private static function image(Image $image): string
    {
        return $image->src !== null ? '<img src="'.self::e($image->src).'" style="'.self::e($image->style).'" />' : '<div class="muted small">['.self::t($image->alt).' unavailable]</div>';
    }

    private static function grid(PhotoGrid $grid): string
    {
        if ($grid->photos === []) {
            return '';
        }
        $width = (int) floor(100 / $grid->columns);
        if ($grid->flush) {
            // Left-aligned rows: every row has all its column cells (padded empty), no cell padding on the left, a gutter on the right and below.
            $cell = fn (array $photo): string => '<td width="'.$width.'%" valign="top" align="left" style="padding: 0 6pt 8pt 0">'.self::image($photo['image']).(($photo['caption'] ?? '') !== '' ? '<div class="small">'.self::t($photo['caption']).'</div>' : '').'</td>';
            $rows = array_map(fn (array $row): string => '<tr>'.implode('', array_map($cell, $row)).str_repeat('<td width="'.$width.'%" style="padding: 0"></td>', $grid->columns - count($row)).'</tr>', array_chunk($grid->photos, $grid->columns));

            return '<table width="100%" class="photo-grid" style="border-collapse: collapse">'.implode('', $rows).'</table>';
        }
        $rows = array_map(fn (array $row): string => '<tr>'.implode('', array_map(fn (array $photo): string => '<td width="'.$width.'%" valign="top" align="center">'.self::image($photo['image']).(($photo['caption'] ?? '') !== '' ? '<div class="small">'.self::t($photo['caption']).'</div>' : '').'</td>', $row)).'</tr>', array_chunk($grid->photos, $grid->columns));

        return '<table width="100%">'.implode('', $rows).'</table>';
    }

    /**
     * Outside HTML, made safe for mPDF: a list item outside any list (common in forwarded email) makes mPDF read a missing
     * list_style_type and fail, so each run of orphan items is wrapped in a list of its own.
     */
    private static function markup(string $html): string
    {
        if (! str_contains($html, '<li')) {
            return self::inert($html);
        }
        $dom = new \DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8"?><div id="croissant-markup">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        foreach (iterator_to_array($dom->getElementsByTagName('li')) as $item) {
            $parent = $item->parentNode;
            if ($parent === null || in_array(strtolower($parent->nodeName), ['ul', 'ol', 'menu'], true)) {
                continue;
            }
            $list = $dom->createElement('ul');
            $parent->insertBefore($list, $item);
            for ($node = $item; $node !== null && ($node instanceof \DOMText ? trim($node->textContent) === '' : strtolower($node->nodeName) === 'li');) {
                $next = $node->nextSibling;
                $list->appendChild($node);
                $node = $next;
            }
        }
        $root = $dom->getElementById('croissant-markup');
        $out = '';
        foreach ($root?->childNodes ?? [] as $child) {
            $out .= $dom->saveHTML($child);
        }

        return self::inert($out);
    }

    /**
     * HTML whose text mPDF will not read as its own fields. mPDF swaps `{PAGENO}`, `{nb}`, `{nbpg}` and `{DATE …}` anywhere on the page, in
     * the body as well as in running regions, so a name or note containing one would print a page number or a date. The brace goes in a
     * span of its own, which splits the token across two text runs; it prints and copies unchanged. Tags are left alone.
     */
    public static function inert(string $html): string
    {
        return (string) preg_replace_callback('/(<[^>]*>)|\{(?=PAGENO\}|nb(?:pg)?\}|DATE\s)/', fn (array $match): string => ($match[1] ?? '') !== '' ? $match[1] : '<span>{</span>', $html);
    }

    /** Escaped, inert text. */
    private static function t(string $value): string
    {
        return self::inert(self::e($value));
    }

    private static function cls(string $class): string
    {
        return $class === '' ? '' : ' class="'.self::e($class).'"';
    }

    private static function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
