<?php

namespace Tests\Unit\Content;

use App\Services\Content\HtmlSanitizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class HtmlSanitizerTest extends TestCase
{
    private HtmlSanitizer $sanitizer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sanitizer = new HtmlSanitizer;
    }

    public function test_it_keeps_the_rich_text_formatting_the_editor_allows(): void
    {
        $html = '<h2>Heading</h2><h3>Sub</h3><h4>Small</h4>'
            .'<p><strong>bold</strong> <b>also bold</b> <em>italic</em> <i>also italic</i> <u>under</u><br>line</p>'
            .'<ul><li>one</li></ul><ol><li>two</li></ol>'
            .'<blockquote>quote</blockquote>'
            .'<a href="https://example.com">link</a>';

        $clean = $this->sanitizer->sanitize($html);

        foreach (['<h2>', '<h3>', '<h4>', '<strong>', '<b>', '<em>', '<i>', '<u>', '<br>', '<ul>', '<ol>', '<li>', '<blockquote>'] as $tag) {
            $this->assertStringContainsString($tag, $clean);
        }

        $this->assertStringContainsString('href="https://example.com"', $clean);
    }

    public function test_it_removes_script_tags_and_their_code(): void
    {
        $clean = $this->sanitizer->sanitize('<p>before</p><script>alert("xss")</script><p>after</p>');

        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('alert', $clean);
        $this->assertStringContainsString('<p>before</p>', $clean);
        $this->assertStringContainsString('<p>after</p>', $clean);
    }

    public function test_it_removes_event_handlers_style_and_unknown_attributes(): void
    {
        $clean = $this->sanitizer->sanitize(
            '<p onclick="alert(1)" style="color:red" class="x" onmouseover="bad()">Text <strong onfocus="bad()">bold</strong></p>'
        );

        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('onmouseover', $clean);
        $this->assertStringNotContainsString('onfocus', $clean);
        $this->assertStringNotContainsString('style', $clean);
        $this->assertStringNotContainsString('class=', $clean);
        $this->assertStringContainsString('<p>Text <strong>bold</strong></p>', $clean);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function dangerousLinks(): array
    {
        return [
            'javascript' => ['javascript:alert(1)'],
            'uppercase javascript' => ['JaVaScRiPt:alert(1)'],
            'leading whitespace' => ['   javascript:alert(1)'],
            'tab inside scheme' => ["java\tscript:alert(1)"],
            'newline inside scheme' => ["java\nscript:alert(1)"],
            'space inside scheme' => ['java script:alert(1)'],
            'html entity tab' => ['jav&#x09;ascript:alert(1)'],
            'data url' => ['data:text/html,<script>alert(1)</script>'],
            'vbscript' => ['vbscript:msgbox(1)'],
            'protocol relative' => ['//evil.example/x'],
            'backslashes' => ['\\\\evil.example\\x'],
        ];
    }

    #[DataProvider('dangerousLinks')]
    public function test_it_rejects_dangerous_links(string $url): void
    {
        $encoded = str_replace('"', '&quot;', $url);
        $clean = $this->sanitizer->sanitize('<a href="'.$encoded.'">click</a>');

        $this->assertStringContainsString('click', $clean);
        $this->assertStringNotContainsString('href=', $clean);
        $this->assertStringNotContainsString('javascript', $clean);
        $this->assertStringNotContainsString('data:', $clean);
        $this->assertStringNotContainsString('vbscript', $clean);
    }

    public function test_it_allows_http_https_mailto_tel_and_relative_urls(): void
    {
        foreach ([
            'https://example.com/page',
            'http://example.com/page',
            'mailto:hola@example.com',
            'tel:+5215551234567',
            '/es/terms',
            '#section',
        ] as $url) {
            $clean = $this->sanitizer->sanitize('<a href="'.e($url).'">link</a>');

            $this->assertStringContainsString('href="'.e($url).'"', $clean, "Expected {$url} to be allowed.");
        }
    }

    public function test_it_forces_noopener_noreferrer_and_limits_target_to_blank(): void
    {
        $blank = $this->sanitizer->sanitize('<a href="https://example.com" target="_blank">x</a>');
        $this->assertStringContainsString('rel="noopener noreferrer"', $blank);
        $this->assertStringContainsString('target="_blank"', $blank);

        $self = $this->sanitizer->sanitize('<a href="https://example.com" target="_self">x</a>');
        $this->assertStringNotContainsString('target=', $self);
        $this->assertStringContainsString('rel="noopener noreferrer"', $self);
    }

    public function test_it_removes_embedded_and_foreign_markup(): void
    {
        $clean = $this->sanitizer->sanitize(
            '<p>kept</p>'
            .'<svg><script>alert(1)</script><text>vector</text></svg>'
            .'<iframe src="https://evil.example">frame</iframe>'
            .'<object data="x">object</object>'
            .'<embed src="x">'
            .'<math><mi>math</mi></math>'
        );

        $this->assertStringNotContainsString('svg', $clean);
        $this->assertStringNotContainsString('iframe', $clean);
        $this->assertStringNotContainsString('object', $clean);
        $this->assertStringNotContainsString('embed', $clean);
        $this->assertStringNotContainsString('math', $clean);
        $this->assertStringNotContainsString('vector', $clean);
        $this->assertStringContainsString('<p>kept</p>', $clean);
    }

    public function test_it_strips_unknown_tags_but_keeps_their_text(): void
    {
        $clean = $this->sanitizer->sanitize('<div><section><p>Kept paragraph</p>plain text</section></div>');

        $this->assertStringNotContainsString('<div', $clean);
        $this->assertStringNotContainsString('<section', $clean);
        $this->assertStringContainsString('<p>Kept paragraph</p>plain text', $clean);
    }

    public function test_it_repairs_nested_and_malformed_html(): void
    {
        $clean = $this->sanitizer->sanitize('<p><strong>bold <em>italic');

        $this->assertStringContainsString('<strong>bold', $clean);
        $this->assertStringContainsString('<em>italic</em>', $clean);
        $this->assertStringContainsString('</p>', $clean);
    }

    public function test_it_keeps_utf8_text_and_is_idempotent(): void
    {
        $once = $this->sanitizer->sanitize('<p>Información legal · niño</p><script>x</script>');
        $twice = $this->sanitizer->sanitize($once);

        $this->assertStringContainsString('Información legal · niño', $once);
        $this->assertSame($once, $twice);
    }

    public function test_empty_and_text_only_input_are_safe(): void
    {
        $this->assertSame('', $this->sanitizer->sanitize(null));
        $this->assertSame('', $this->sanitizer->sanitize('   '));
        $this->assertSame('plain &amp; safe', $this->sanitizer->sanitize('plain & safe'));
    }
}
