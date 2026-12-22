<?php

use Mpdf\Mpdf;
use Tey\Croissant\DocumentBuilder;
use Tey\Croissant\Nodes\Cell;
use Tey\Croissant\Nodes\Markup;
use Tey\Croissant\Nodes\PageBreak;
use Tey\Croissant\Nodes\Table;
use Tey\Croissant\Nodes\Text;
use Tey\Croissant\Renderers\MpdfRenderer;
use Tey\Croissant\Renderers\PdfFiles;
use Tey\Croissant\Theme;

/** mPDF's own font folder, whose DejaVu faces stand in for an app's typeface. */
function mpdfFonts(): string
{
    return dirname((string) (new ReflectionClass(Mpdf::class))->getFileName(), 2).'/ttfonts';
}

it('numbers every page from the footer slots and gives page 1 its own header', function () {
    $pdf = croissantRender(DocumentBuilder::make('Regions')
        ->add(new Text('One'), new PageBreak, new Text('Two'), new PageBreak, new Text('Three'))
        ->footer(['left' => 'Agreement A-1', 'right' => 'Page {page} of {pages}'])
        ->header(['left' => 'Running header'])
        ->firstHeader(['left' => 'First page band'])
        ->build());
    $pages = croissantPages($pdf);

    expect($pages[0])->toContain('First page band', 'Page 1 of 3', 'Agreement A-1')->not->toContain('Running header')
        ->and($pages[1])->toContain('Running header', 'Page 2 of 3')->not->toContain('First page band')
        ->and($pages[2])->toContain('Page 3 of 3');
});

it("embeds the theme's face (subset) as the document's typeface, and DejaVu Sans without one", function () {
    $theme = new Theme('house', mpdfFonts(), ['R' => 'DejaVuSerif.ttf', 'B' => 'DejaVuSerif-Bold.ttf']);

    expect(croissantFonts(croissantRender(DocumentBuilder::make('Themed')->add(new Text('Body'))->theme($theme)->build())))->toBe(['DejaVuSerif'])
        ->and(croissantFonts(croissantRender(croissantDocument([new Text('Body')]))))->toBe(['DejaVuSans']);
});

it('prints Chinese, Japanese and Korean names in a font that has their glyphs, with or without a theme', function () {
    $names = [new Text('Attendees: Ada Lovelace, 王小明, 山田花子, 김민준'), new Table(['Name', 'Role'], [[new Cell('李华'), 'Chair'], ['박서연', 'Secretary']])];
    $theme = new Theme('house', mpdfFonts(), ['R' => 'DejaVuSerif.ttf']);

    // DejaVu has no Han, kana or Hangul: without script-to-font fallback every one of these names prints as empty boxes.
    foreach ([croissantDocument($names), DocumentBuilder::make('Themed')->add(...$names)->theme($theme)->build()] as $document) {
        $pdf = croissantRender($document);
        expect(croissantFonts($pdf))->toContain('Sun-ExtA', 'UnBatang')
            ->and(implode('', croissantPages($pdf)))->toContain('王小明', '山田花子', '김민준', '李华', '박서연', 'Ada Lovelace');
    }
});

it("prints mPDF's own page and date tokens as typed in text and footer slots, and only Croissant's {page} and {pages} as page fields", function () {
    $typed = 'Team {PAGENO} {nb} {nbpg} {DATE Y}';
    $pdf = croissantRender(DocumentBuilder::make('Tokens')
        ->add(new Text($typed), new Table(['Name'], [[$typed]]), new Markup('<p>'.$typed.'</p>'), new PageBreak, new Text('Two'))
        ->footer(['left' => $typed, 'right' => 'Page {page} of {pages}'])
        ->build());
    $pages = croissantPages($pdf);

    expect(substr_count($pages[0], $typed))->toBe(4)
        ->and($pages[0])->toContain('Page 1 of 2')
        ->and($pages[1])->toContain($typed, 'Page 2 of 2');
});

it('prints CJK punctuation beside Latin text in a font that has it', function () {
    // DejaVu has no 、（）「」: with only Latin letters around them, script detection keeps DejaVu and they print as boxes unless substituted.
    $pdf = croissantRender(croissantDocument([new Text('Ada、Bob（Chair）「Note」')]));

    expect(croissantFonts($pdf))->toContain('DejaVuSans', 'Sun-ExtA');
});

it('fetches nothing: a remote image, stylesheet or CSS url in a document never reaches the network', function () {
    $server = stream_socket_server('tcp://127.0.0.1:0', $errorCode, $error);
    expect($server)->not->toBeFalse();
    stream_set_blocking($server, false);
    $origin = 'http://'.stream_socket_get_name($server, false);
    $document = croissantDocument(
        [new Markup('<link rel="stylesheet" href="'.$origin.'/sheet.css"><p class="bg">x <img src="'.$origin.'/pixel.png"> <a href="'.$origin.'/">y</a></p>')],
        '@import url('.$origin.'/import.css); .bg { background-image: url('.$origin.'/bg.png) }',
    );

    expect(croissantRender($document))->toStartWith('%PDF-');
    // A connection attempt would wait in the listener's backlog; there is none.
    expect(@stream_socket_accept($server, 0))->toBeFalse();
    fclose($server);
});

it('writes rendered bytes to a temporary file in a folder it makes on first use', function () {
    $directory = __DIR__.'/tmp/files-'.bin2hex(random_bytes(4));
    $path = PdfFiles::temporary('%PDF-1.4 test', $directory);

    expect(file_get_contents($path))->toBe('%PDF-1.4 test')->and(dirname($path))->toBe($directory);
    unlink($path);
    rmdir($directory);
});

it('names its engine and the installed version', function () {
    $renderer = new MpdfRenderer;

    expect($renderer->engine())->toBe('mpdf')->and($renderer->version())->toMatch('/^v?8\.\d+/');
});
