<?php

namespace Tey\Croissant;

use Tey\Croissant\Nodes\Node;

/**
 * Builds a Document without writing a class: `DocumentBuilder::make('Minutes')->add(...$nodes)->footer([...])->build()`. Each method sets
 * one thing and returns the builder; later calls win. New features arrive here as new methods, so documents built this way never need
 * a change to the Document contract.
 */
final class DocumentBuilder
{
    /** @var list<Node> */
    private array $body = [];

    private string $css = '';

    /** @var array{format: string, orientation: string, margin: int, footer: string|array{left?: string, center?: string, right?: string}, header?: array{left?: string, center?: string, right?: string}|null, first_header?: array{left?: string, center?: string, right?: string}|null, watermark?: ?string, theme?: Theme|null} */
    private array $options = ['format' => 'Letter', 'orientation' => 'P', 'margin' => 15, 'footer' => []];

    private function __construct(private readonly string $title) {}

    /** A Letter portrait document with 15 mm margins and no running regions, until set otherwise. */
    public static function make(string $title): self
    {
        return new self($title);
    }

    /** Appends nodes to the body, in order. */
    public function add(Node ...$nodes): self
    {
        array_push($this->body, ...array_values($nodes));

        return $this;
    }

    public function css(string $css): self
    {
        $this->css = $css;

        return $this;
    }

    /** The sheet (`A4`, `Letter`…), `P` or `L`, and the margin in mm. */
    public function page(string $format = 'Letter', string $orientation = 'P', int $margin = 15): self
    {
        $this->options = [...$this->options, 'format' => $format, 'orientation' => $orientation, 'margin' => $margin];

        return $this;
    }

    /**
     * The footer on every page; `{page}` and `{pages}` become the page number and count.
     *
     * @param  array{left?: string, center?: string, right?: string}  $slots  escaped HTML snippets
     */
    public function footer(array $slots): self
    {
        $this->options['footer'] = $slots;

        return $this;
    }

    /** @param  array{left?: string, center?: string, right?: string}|null  $slots  the header on every page (null for none) */
    public function header(?array $slots): self
    {
        $this->options['header'] = $slots;

        return $this;
    }

    /** @param  array{left?: string, center?: string, right?: string}|null  $slots  replaces the header on page 1 only, such as a logo band */
    public function firstHeader(?array $slots): self
    {
        $this->options['first_header'] = $slots;

        return $this;
    }

    /** Faint text across every page, such as VOID or DRAFT; null for none. */
    public function watermark(?string $text): self
    {
        $this->options['watermark'] = $text;

        return $this;
    }

    /** The typeface to embed; null for the engine's default. */
    public function theme(?Theme $theme): self
    {
        $this->options['theme'] = $theme;

        return $this;
    }

    /** The document as it stands; later changes to the builder do not reach it. */
    public function build(): Document
    {
        return new readonly class($this->title, $this->body, $this->css, $this->options) implements Document
        {
            /**
             * @param  list<Node>  $nodes
             * @param  array{format: string, orientation: string, margin: int, footer: string|array{left?: string, center?: string, right?: string}, header?: array{left?: string, center?: string, right?: string}|null, first_header?: array{left?: string, center?: string, right?: string}|null, watermark?: ?string, theme?: Theme|null}  $settings
             */
            public function __construct(private string $name, private array $nodes, private string $styles, private array $settings) {}

            public function title(): string
            {
                return $this->name;
            }

            public function body(): array
            {
                return $this->nodes;
            }

            public function css(): string
            {
                return $this->styles;
            }

            public function options(): array
            {
                return $this->settings;
            }
        };
    }
}
