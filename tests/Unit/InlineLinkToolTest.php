<?php

declare(strict_types=1);

namespace MagnaCms\Blog\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The "Link" card block is registered under the name `link`, which replaces
 * Editor.js's own inline link tool. A block's sanitize rules are the union of
 * its inline tools' rules, so with no inline tool allowing <a> the editor
 * stripped links from headings, lists, quotes, tables, callouts, CTAs, covers,
 * details and footnotes before save, and offered no Link button. The plugin
 * ships its own inline link tool under a different name; this guards it in the
 * source and in the built bundle the site loads.
 */
final class InlineLinkToolTest extends TestCase
{
    private const ROOT = __DIR__.'/../..';

    public function test_inline_link_tool_is_inline_and_keeps_anchors(): void
    {
        $js = (string) file_get_contents(self::ROOT.'/resources/js/editor/tools/inline-link.js');

        $this->assertMatchesRegularExpression('/static get isInline\(\)\s*\{\s*return true;/', $js);
        $this->assertMatchesRegularExpression('/static get sanitize\(\)\s*\{\s*return \{ a: \{ href: true \} \};/', $js);
    }

    public function test_editor_registers_it_under_a_name_the_link_block_does_not_take(): void
    {
        $js = (string) file_get_contents(self::ROOT.'/resources/js/editor/index.js');

        $this->assertStringContainsString("import InlineLink from './tools/inline-link.js';", $js);
        $this->assertStringContainsString('inlineLink: { class: InlineLink }', $js);
        $this->assertStringContainsString('link: { class: Link }', $js);
    }

    public function test_built_editor_bundle_carries_the_inline_link_tool(): void
    {
        $bundle = (string) file_get_contents(self::ROOT.'/dist/blog-editor.js');

        $this->assertStringContainsString(
            'title(){return"Link"}static get sanitize(){return{a:{href:!0}}}',
            $bundle,
            'dist/blog-editor.js is stale: run npm run build.',
        );
        $this->assertMatchesRegularExpression('/inlineLink:\{class:[A-Za-z0-9_$]+\}/', $bundle);
    }

    public function test_inline_link_tool_is_enabled_in_the_editor_tool_list(): void
    {
        // resolveTools() keeps only the names in blog.editor.tools, so a tool
        // missing from this list never reaches the editor however it is registered.
        $config = require self::ROOT.'/config/blog.php';

        $this->assertContains('inlineLink', $config['editor']['tools']);
    }
}
