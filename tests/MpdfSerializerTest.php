<?php

use Tey\Croissant\Nodes\Box;
use Tey\Croissant\Nodes\Cell;
use Tey\Croissant\Nodes\Column;
use Tey\Croissant\Nodes\Columns;
use Tey\Croissant\Nodes\Heading;
use Tey\Croissant\Nodes\Image;
use Tey\Croissant\Nodes\Markup;
use Tey\Croissant\Nodes\Node;
use Tey\Croissant\Nodes\PhotoGrid;
use Tey\Croissant\Nodes\Span;
use Tey\Croissant\Nodes\Table;
use Tey\Croissant\Nodes\Text;
use Tey\Croissant\Renderers\MpdfRenderer;
use Tey\Croissant\Renderers\MpdfSerializer;

it('serialises slots into one region with mPDF page fields', function () {
    expect(MpdfRenderer::slots(['left' => 'A', 'right' => 'Page {page} of {pages}'], 'croissant-footer'))
        ->toBe('<table width="100%" class="croissant-footer"><tr><td width="70%" align="left">A</td><td width="30%" align="right">Page {PAGENO} of {nbpg}</td></tr></table>')
        ->and(MpdfRenderer::slots(['left' => 'A', 'center' => 'B', 'right' => 'C'], 'x'))->toContain('<td width="34%" align="center">B</td>');
});

it('escapes text, keeps boxes together as one cell, repeats table heads and lays columns out as a table', function () {
    expect(MpdfSerializer::html(new Text([Span::strong('<b>'), new Span(' & ok', 'muted')])))->toBe('<p><b>&lt;b&gt;</b><span class="muted"> &amp; ok</span></p>')
        ->and(MpdfSerializer::html(new Box([new Heading('Kept')], 'hero-cell')))->toBe('<table width="100%" style="page-break-inside: avoid"><tr><td class="hero-cell"><h2>Kept</h2></td></tr></table>')
        ->and(MpdfSerializer::html(new Box([new Heading('Flowing')], 'card', keepTogether: false)))->toBe('<div class="card"><h2>Flowing</h2></div>')
        ->and(MpdfSerializer::html(new Table(['A', new Cell('B', numeric: true)], [], empty: 'None')))->toBe('<table width="100%" class="grid"><thead><tr><th>A</th><th class="num">B</th></tr></thead><tbody><tr><td colspan="2" class="muted">None</td></tr></tbody></table>')
        ->and(MpdfSerializer::html(new Columns([new Column(60, [new Text('L')]), new Column(36, [new Text('R')], 'right')])))->toBe('<table width="100%"><tr><td width="60%" valign="top"><p>L</p></td><td width="4%"></td><td width="36%" valign="top" align="right"><p>R</p></td></tr></table>')
        ->and(MpdfSerializer::html(new Markup('<i>trusted</i>')))->toBe('<i>trusted</i>');
});

it("styles and places a column's cell from its class and valign", function () {
    expect(MpdfSerializer::html(new Columns([new Column(50, [new Text('A')], class: 'rule-right', valign: 'bottom'), new Column(50, [])], gutter: 0)))
        ->toBe('<table width="100%"><tr><td width="50%" valign="bottom" class="rule-right"><p>A</p></td><td width="50%" valign="top"></td></tr></table>');
});

it('keeps a lone photo in its column on a flush grid, and names a missing image', function () {
    $html = MpdfSerializer::html(new PhotoGrid([['image' => new Image('data:image/png;base64,AAAA', 'Front'), 'caption' => 'Front']], columns: 3, flush: true));

    expect(substr_count($html, '<td width="33%"'))->toBe(3)
        ->and(MpdfSerializer::html(new Image(null, 'Site plan')))->toBe('<div class="muted small">[Site plan unavailable]</div>');
});

it('wraps list items found outside a list, which mPDF cannot lay out on their own', function () {
    expect(MpdfSerializer::html(new Markup('<p>Hi</p><li>one</li><li>two</li><p>Bye</p>')))->toBe('<p>Hi</p><ul><li>one</li><li>two</li></ul><p>Bye</p>');
});

it("splits mPDF's tokens in text so the engine cannot swap them, leaving tags and other braces alone", function () {
    expect(MpdfSerializer::html(new Text('{PAGENO} {nb} {nbpg} {DATE Y} {page} {nbpu}')))->toBe('<p><span>{</span>PAGENO} <span>{</span>nb} <span>{</span>nbpg} <span>{</span>DATE Y} {page} {nbpu}</p>')
        ->and(MpdfSerializer::inert('<a title="{PAGENO}">{PAGENO}</a>'))->toBe('<a title="{PAGENO}"><span>{</span>PAGENO}</a>');
});

it('refuses a node it does not know', function () {
    expect(fn () => MpdfSerializer::html(new class implements Node {}))->toThrow(InvalidArgumentException::class);
});
