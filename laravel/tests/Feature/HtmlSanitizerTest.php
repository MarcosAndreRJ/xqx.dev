<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Support\HtmlSanitizer;
use Tests\TestCase;

class HtmlSanitizerTest extends TestCase
{
    public function test_removes_script_tags_with_their_content(): void
    {
        $this->assertSame('Oi', HtmlSanitizer::clean('<script>alert(1)</script>Oi'));
        $this->assertStringNotContainsString('alert', HtmlSanitizer::clean('<style>x</style><iframe src="a"></iframe>Ok'));
    }

    public function test_removes_event_handler_attributes(): void
    {
        $out = HtmlSanitizer::clean('<p onclick="x()" class="a" style="color:red">Texto</p><img src=x onerror=alert(1)>');

        $this->assertSame('<p>Texto</p>', $out);
    }

    public function test_blocks_javascript_urls_including_obfuscated_ones(): void
    {
        $inputs = [
            '<a href="javascript:alert(1)">a</a>',
            '<a href="JaVa'."\n".'Script:alert(1)">a</a>',
            '<a href="JaVa&#x09;Script:alert(1)">a</a>',
            '<a href=" javascript:alert(1)">a</a>',
            '<a href="data:text/html,<script>alert(1)</script>">a</a>',
            '<a href="vbscript:msgbox(1)">a</a>',
        ];

        foreach ($inputs as $input) {
            $out = HtmlSanitizer::clean($input);
            $this->assertStringNotContainsString('href', $out, $input);
            $this->assertStringContainsString('>a</a>', $out, $input);
            $this->assertStringNotContainsString('script', strtolower($out), $input);
        }
    }

    public function test_keeps_allowed_structure(): void
    {
        $out = HtmlSanitizer::clean('<h2>Título</h2><p>Um <strong>forte</strong> e <em>ênfase</em>.</p><ul><li>item</li></ul>');

        $this->assertSame('<h2>Título</h2><p>Um <strong>forte</strong> e <em>ênfase</em>.</p><ul><li>item</li></ul>', $out);
    }

    public function test_adds_rel_and_target_to_external_links(): void
    {
        $out = HtmlSanitizer::clean('<a href="https://exemplo.com/x" onclick="a()">site</a> <a href="mailto:contato@exemplo.com">mail</a>');

        $this->assertStringContainsString('<a href="https://exemplo.com/x" target="_blank" rel="noopener noreferrer">site</a>', $out);
        $this->assertStringContainsString('<a href="mailto:contato@exemplo.com">mail</a>', $out);
    }

    public function test_normalizes_b_i_and_div(): void
    {
        $this->assertSame(
            '<p><strong>a</strong> <em>b</em></p><p>c</p>',
            HtmlSanitizer::clean('<div><b>a</b> <i>b</i></div><div>c</div>')
        );
    }

    public function test_unknown_tags_are_unwrapped_keeping_text(): void
    {
        $this->assertSame('<p>um dois</p>', HtmlSanitizer::clean('<p><span style="color:red">um</span> <font>dois</font></p>'));
    }

    public function test_removes_empty_paragraphs(): void
    {
        $this->assertSame('<p>x</p>', HtmlSanitizer::clean('<p></p><p>&nbsp;</p><p>x</p><p><br></p>'));
    }

    public function test_returns_empty_string_without_text(): void
    {
        $this->assertSame('', HtmlSanitizer::clean(null));
        $this->assertSame('', HtmlSanitizer::clean('   '));
        $this->assertSame('', HtmlSanitizer::clean('<p> </p><hr><img src="x">'));
    }

    public function test_plain_text_is_escaped_in_output(): void
    {
        $this->assertSame('Tom &amp; Jerry &lt; 2', HtmlSanitizer::clean('Tom & Jerry < 2'));
    }

    public function test_model_stores_sanitized_description(): void
    {
        $product = new Product(['description' => '<p onclick="x()">Oi <script>alert(1)</script></p>']);

        $this->assertSame('<p>Oi </p>', $product->description);
        $this->assertNull((new Product(['description' => null]))->description);
    }

    public function test_legacy_plain_text_becomes_paragraphs_in_description_html(): void
    {
        $product = new Product(['description' => "linha 1\nlinha 2\n\nlinha 3"]);

        $this->assertSame("<p>linha 1<br />\nlinha 2</p>\n<p>linha 3</p>", $product->description_html);
    }

    public function test_plain_text_with_ampersand_is_not_double_escaped(): void
    {
        $product = new Product(['description' => 'Tom & Jerry']);

        $this->assertSame('<p>Tom &amp; Jerry</p>', $product->description_html);
    }
}
