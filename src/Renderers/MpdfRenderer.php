<?php

namespace Tey\Croissant\Renderers;

use Composer\InstalledVersions;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\HTMLParserMode;
use Mpdf\Mpdf;
use Tey\Croissant\Document;
use Tey\Croissant\Renderer;
use Tey\Croissant\Theme;

/**
 * The mPDF adapter: no remote fetches (documents embed their images; no stream wrapper is allowed, so a URL in a document fetches nothing),
 * UTF-8, page footer from the document. Text in a script the document's face lacks (Chinese, Japanese, Korean, Thai…) is marked with its
 * language and set in mPDF's font for it, so a name in any script prints instead of empty boxes; a character the current font lacks
 * between scripts (CJK punctuation such as 、 or （） beside Latin text) is set in a font that has it (`useSubstitutions`).
 */
final class MpdfRenderer implements Renderer
{
    /** @param  string|null  $tempDir  mPDF's scratch folder; default PdfFiles::directory() (the app's storage in Laravel) */
    public function __construct(private readonly ?string $tempDir = null) {}

    public function render(Document $document): string
    {
        $options = $document->options();
        $header = $options['header'] ?? null;
        $first = $options['first_header'] ?? null;
        $headed = $header !== null || $first !== null;
        $theme = $options['theme'] ?? null;
        $fonts = [];
        if ($theme instanceof Theme) {
            // Register the theme's faces beside mPDF's own fonts and make it the default; glyphs are subset into the file.
            $defaults = (new ConfigVariables)->getDefaults();
            $fonts = ['fontDir' => [...$defaults['fontDir'], $theme->directory], 'fontdata' => [...(new FontVariables)->getDefaults()['fontdata'], $theme->family => $theme->faces], 'default_font' => $theme->family];
        }
        $mpdf = new Mpdf([...['tempDir' => $this->tempDir ?? PdfFiles::directory(), 'mode' => 'utf-8', 'format' => $options['format'].($options['orientation'] === 'L' ? '-L' : ''), 'margin_left' => $options['margin'], 'margin_right' => $options['margin'], 'margin_top' => $options['margin'] + ($headed ? 10 : 0), 'margin_bottom' => $options['margin'] + 6, 'margin_header' => 6, 'margin_footer' => 6, 'default_font' => 'dejavusans', 'whitelistStreamWrappers' => [], 'autoScriptToLang' => true, 'autoLangToFont' => true, 'useSubstitutions' => true], ...$fonts]);
        $mpdf->SetTitle($document->title());
        // Running regions are named so page 1 can carry its own header (`@page :first`); an @page rule must name the footer too or drops it.
        $footer = is_array($options['footer']) ? self::slots($options['footer'], 'croissant-footer') : $options['footer'];
        $regions = '<htmlpagefooter name="croissantFooter">'.$footer.'</htmlpagefooter>';
        $running = $header !== null ? ' header: html_croissantHeader;' : '';
        $pages = '@page { footer: html_croissantFooter;'.$running.' }';
        if ($header !== null) {
            $regions .= '<htmlpageheader name="croissantHeader">'.self::slots($header, 'croissant-header').'</htmlpageheader>';
        }
        if ($first !== null) {
            $regions .= '<htmlpageheader name="croissantFirst">'.self::slots($first, 'croissant-header').'</htmlpageheader>';
            $pages .= ' @page :first { footer: html_croissantFooter; header: html_croissantFirst; }';
        }
        if (($options['watermark'] ?? null) !== null) {
            $mpdf->SetWatermarkText($options['watermark'], 0.08);
            $mpdf->showWatermarkText = true;
        }
        // Embedded (base64) photos make the body exceed PCRE's default backtrack limit; raise it for this render only.
        $limit = ini_get('pcre.backtrack_limit');
        ini_set('pcre.backtrack_limit', '100000000');
        try {
            $mpdf->WriteHTML($document->css().$pages, HTMLParserMode::HEADER_CSS);
            $mpdf->WriteHTML($regions.MpdfSerializer::html($document->body()), HTMLParserMode::HTML_BODY);

            return $mpdf->Output('', 'S');
        } finally {
            ini_set('pcre.backtrack_limit', (string) $limit);
        }
    }

    /**
     * A running region from left/center/right slots: one full-width table (mPDF keeps cell styles). Only Croissant's `{page}` and `{pages}`
     * become mPDF's page fields; mPDF's own tokens typed in a slot print as typed.
     *
     * @param  array{left?: string, center?: string, right?: string}  $slots
     */
    public static function slots(array $slots, string $class): string
    {
        // Without a centre slot the left one takes the room (footer lines, an address), the right stays compact (page numbers).
        $widths = ($slots['center'] ?? '') === '' ? ['left' => 70, 'center' => 0, 'right' => 30] : ['left' => 33, 'center' => 34, 'right' => 33];
        $cells = '';
        foreach (['left', 'center', 'right'] as $side) {
            if ($widths[$side] === 0) {
                continue;
            }
            $cells .= '<td width="'.$widths[$side].'%" align="'.$side.'">'.strtr(MpdfSerializer::inert($slots[$side] ?? ''), ['{page}' => '{PAGENO}', '{pages}' => '{nbpg}']).'</td>';
        }

        return '<table width="100%" class="'.$class.'"><tr>'.$cells.'</tr></table>';
    }

    public function engine(): string
    {
        return 'mpdf';
    }

    public function version(): string
    {
        return (string) InstalledVersions::getPrettyVersion('mpdf/mpdf');
    }
}
