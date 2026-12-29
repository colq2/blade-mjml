<?php

use colq2\BladeMjml\Tests\Fixtures\BladeOutputComponent;
use Illuminate\Support\Facades\Blade;

/*
 * The prepared template is compiled by Blade a second time. View data that contains Blade or
 * PHP syntax must be printed as it is, never compiled or executed.
 */

$data = [
    'text' => '{{ 7 * 191 }} {!! 3 * 1103 !!} @php echo 11 * 1009; @endphp @if(true) a@b.example',
    'href' => 'https://example.com/?a={{7*191}}&b=@php',
    'comment' => '<?php echo 13 * 1013; ?> {{ 7 * 191 }}',
];

$template = <<<'HTML'
<mjml>
    <mj-head>
        <mj-title>{{ $text }}</mj-title>
    </mj-head>
    <mj-body>
        <mj-section>
            <mj-column>
                <mj-text css-class="{{ $text }}">{{ $text }} <a href="{{ $href }}">link</a></mj-text>
                <mj-button href="{{ $href }}" title="{{ $text }}">{{ $text }}</mj-button>
                <mj-raw><!-- {!! $comment !!} --></mj-raw>
            </mj-column>
        </mj-section>
    </mj-body>
</mjml>
HTML;

it('does not compile or execute blade or php syntax from view data', function () use ($template, $data) {
    $html = (string) blade($template, $data);

    expect($html)->toContain('{{ 7 * 191 }}')
        ->and($html)->toContain('{!! 3 * 1103 !!}')
        ->and($html)->toContain('@php echo 11 * 1009; @endphp @if(true) a@b.example')
        ->and($html)->toContain('href="https://example.com/?a={{7*191}}&amp;b=@php"')
        ->and($html)->toContain('<!-- <?php echo 13 * 1013; ?> {{ 7 * 191 }} -->')
        ->and($html)->not->toContain('1337')
        ->and($html)->not->toContain('3309')
        ->and($html)->not->toContain('11099')
        ->and($html)->not->toContain('13169');
});

it('renders view data with blade syntax like mjml renders the same text', function () use ($data) {
    $template = <<<'HTML'
<mjml>
    <mj-body>
        <mj-section>
            <mj-column>
                <mj-text>{{ $text }}</mj-text>
                <mj-button href="{{ $href }}">{{ $text }}</mj-button>
            </mj-column>
        </mj-section>
    </mj-body>
</mjml>
HTML;

    $mjml = str_replace(
        ['{{ $text }}', '{{ $href }}'],
        [e($data['text']), e($data['href'])],
        $template,
    );

    expect((string) blade($template, $data))->toEqualMjmlHtml($mjml);
});

it('still compiles the blade output of components defined outside the package', function () {
    Blade::component(BladeOutputComponent::class, 'mj-blade-output');

    $html = (string) blade(<<<'HTML'
<mjml>
    <mj-body>
        <mj-raw><x-mj-blade-output>inside</x-mj-blade-output></mj-raw>
    </mj-body>
</mjml>
HTML);

    expect($html)->toContain('<b>inside</b>');
});
