<?php

use Tey\Croissant\DocumentBuilder;
use Tey\Croissant\Nodes\Heading;
use Tey\Croissant\Nodes\Text;
use Tey\Croissant\Theme;

it('starts as a Letter portrait document with no running regions', function () {
    $document = DocumentBuilder::make('Minutes')->build();

    expect($document->title())->toBe('Minutes')
        ->and($document->body())->toBe([])
        ->and($document->css())->toBe('')
        ->and($document->options())->toBe(['format' => 'Letter', 'orientation' => 'P', 'margin' => 15, 'footer' => []]);
});

it('collects nodes in order and sets each option, the later call winning', function () {
    $theme = new Theme('face', '/fonts', ['R' => 'Face.ttf']);
    $heading = new Heading('Minutes');
    $first = new Text('First');
    $second = new Text('Second');
    $document = DocumentBuilder::make('Minutes')
        ->add($heading)
        ->add($first, $second)
        ->css('p { color: red }')
        ->page('A4', 'L', 10)
        ->page('A5', 'L', 12)
        ->footer(['right' => 'Page {page} of {pages}'])
        ->header(['left' => 'Board'])
        ->firstHeader(['center' => 'Logo'])
        ->watermark('DRAFT')
        ->theme($theme)
        ->build();

    expect($document->body())->toBe([$heading, $first, $second])
        ->and($document->css())->toBe('p { color: red }')
        ->and($document->options())->toBe(['format' => 'A5', 'orientation' => 'L', 'margin' => 12, 'footer' => ['right' => 'Page {page} of {pages}'], 'header' => ['left' => 'Board'], 'first_header' => ['center' => 'Logo'], 'watermark' => 'DRAFT', 'theme' => $theme]);
});

it('builds a document that later changes to the builder do not reach', function () {
    $builder = DocumentBuilder::make('Minutes')->add(new Text('Kept'));
    $document = $builder->build();
    $builder->add(new Text('Later'))->watermark('VOID');

    expect($document->body())->toHaveCount(1)->and($document->options())->not->toHaveKey('watermark');
});

it('renders a built document', function () {
    expect(croissantRender(DocumentBuilder::make('Minutes')->add(new Heading('Minutes'), new Text('Called to order.'))->watermark('DRAFT')->build()))->toStartWith('%PDF-');
});
