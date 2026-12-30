<?php

use App\Rules\RichTextMax;
use App\Support\RichText;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

uses(TestCase::class);

it('keeps what the editor produces', function (): void {
    $html = '<h2>Titel</h2><p><strong>fett</strong> <em>kursiv</em> <s>weg</s> <u>unten</u></p>'
        .'<ol start="3"><li><p>Punkt</p></li></ol><blockquote><p>Zitat</p></blockquote>'
        .'<table><tbody><tr><th colspan="2"><p>Kopf</p></th></tr><tr><td><p>1</p></td></tr></tbody></table>'
        .'<p><a href="https://example.org/">Link</a> <a href="/1/infos">hier</a></p>';

    expect(RichText::clean($html))->toBe($html)
        ->and(RichText::clean(RichText::clean($html)))->toBe($html);
});

it('removes whatever could run', function (string $html): void {
    expect(strtolower(RichText::clean($html)))
        ->not->toMatch('/<(script|style|iframe|svg|math|form|input|object|embed)|<[^>]*\son\w+\s*=|<[^>]*(javascript|vbscript|data):|<[^>]*style=/')
        ->not->toContain('alert(');
})->with([
    '<script>alert(1)</script>',
    '<img src=x onerror=alert(1)>',
    '<img src="data:image/svg+xml,<svg onload=alert(1)>">',
    '<a href="javascript:alert(1)">x</a>',
    '<a href="JaVaScRiPt:alert(1)">x</a>',
    '<a href="java&#115;cript:alert(1)">x</a>',
    "<a href=\"java\tscript:alert(1)\">x</a>",
    '<a href="data:text/html;base64,PHNjcmlwdD5hbGVydCgxKTwvc2NyaXB0Pg==">x</a>',
    '<svg><style><img src=x onerror=alert(1)></style></svg>',
    '<iframe srcdoc="<script>alert(1)</script>"></iframe>',
    '<p style="position:fixed" onclick="alert(1)">x</p>',
    '<form action="https://evil.example"><input name="p"></form>',
]);

it('keeps the text of elements it does not allow', function (): void {
    expect(RichText::clean('<div><span class="x">Text</span></div>'))->toBe('Text');
});

it('does not cut long texts off', function (): void {
    expect(RichText::clean('<p>'.str_repeat('Wort ', 10000).'Ende</p>'))->toContain('Ende');
});

it('takes a text without content for empty', function (?string $html): void {
    expect(RichText::clean($html))->toBe('');
})->with([null, '', '<p></p>', '<p> &nbsp;<br></p>', '<h1></h1><p></p>']);

it('limits the text, not the markup around it', function (string $html, bool $passes): void {
    expect(Validator::make(['text' => $html], ['text' => new RichTextMax(10)])->passes())->toBe($passes);
})->with([
    'exactly full' => ['<p><strong>äöü&amp;567890</strong></p>', true],
    'one too many' => ['<p>12345678901</p>', false],
    'nothing but markup' => [str_repeat('<b></b>', 50), false],
]);
