<?php

use App\Support\RichText;

test('sanitize keeps the allowed formatting and strips scripts, handlers and unsafe links', function (): void {
    $html = '<h2 style="color:red">Title</h2><p onclick="steal()">Hi <strong>there</strong><script>alert(1)</script></p>'
        .'<a href="javascript:alert(1)">bad</a><a href="https://example.com" target="_blank">good</a><img src="x.png">';

    $clean = RichText::sanitize($html);

    expect($clean)
        ->toContain('<h2>Title</h2>')
        ->toContain('<p>Hi <strong>there</strong></p>')
        ->toContain('<a href="https://example.com" target="_blank" rel="noopener noreferrer">good</a>')
        ->not->toContain('script')
        ->not->toContain('onclick')
        ->not->toContain('javascript:')
        ->not->toContain('<img');
});

test('sanitize returns null for empty markup', function (string $html): void {
    expect(RichText::sanitize($html))->toBeNull();
})->with([
    'blank string' => '   ',
    'empty paragraph' => '<p> </p>',
]);

test('plain text is converted to escaped paragraphs and back', function (): void {
    $html = RichText::fromPlainText("First <line>\nstill first\n\nSecond");

    expect($html)->toBe("<p>First &lt;line&gt;<br>\nstill first</p><p>Second</p>")
        ->and(RichText::toPlainText('<p>Hello <em>bead</em></p><p>world</p>'))->toBe('Hello bead world')
        ->and(RichText::toPlainText('<p>Hello <em>bead</em> world</p>', 9))->toStartWith('Hello bea')->not->toContain('world');
});
