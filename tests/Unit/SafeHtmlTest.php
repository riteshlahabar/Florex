<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Html\SafeHtml;
use PHPUnit\Framework\TestCase;

class SafeHtmlTest extends TestCase
{
    public function test_formatting_survives(): void
    {
        $html = '<h2>Care</h2><p>Keep <strong>cool</strong>. <a href="/faq">FAQ</a></p><ul><li>One</li></ul>';

        $this->assertSame($html, SafeHtml::clean($html));
    }

    public function test_scripts_handlers_and_script_urls_are_removed(): void
    {
        $clean = (string) SafeHtml::clean(
            '<p onclick="steal()">Hi<script>alert(1)</script></p>'
            .'<a href="javascript:alert(1)">x</a><a href=" JaVa&#10;script:alert(1)">y</a>'
            .'<img src="data:image/svg+xml,..." onerror="x()"><iframe src="https://evil"></iframe>'
            .'<a href="//evil.example">z</a>'
        );

        foreach (['script', 'onclick', 'onerror', 'javascript', 'iframe', 'data:', '//evil'] as $bad) {
            $this->assertStringNotContainsStringIgnoringCase($bad, $clean);
        }
        $this->assertStringContainsString('Hi', $clean);
    }

    public function test_unknown_tags_keep_their_text(): void
    {
        $this->assertSame('<p>Fresh roses</p>', SafeHtml::clean('<p><font color="red">Fresh roses</font></p>'));
    }

    public function test_new_tabs_get_noopener(): void
    {
        $this->assertStringContainsString('rel="noopener noreferrer"', (string) SafeHtml::clean('<a href="https://x.example" target="_blank">x</a>'));
    }

    public function test_seeded_prototype_blocks_survive_an_admin_save(): void
    {
        $html = '<details class="faq-row"><summary>When?</summary><p>Tomorrow.</p></details>'
            .'<article class="simple-card"><h3>Fresh</h3></article>';

        $this->assertSame($html, SafeHtml::clean($html));
    }

    public function test_a_class_value_that_is_not_plain_tokens_is_dropped(): void
    {
        $clean = (string) SafeHtml::clean('<p class="x&quot; onclick=&quot;y" style="color:red">t</p>');

        $this->assertSame('<p>t</p>', $clean);
    }
}
