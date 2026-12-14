<?php

declare(strict_types=1);

namespace MagnaCms\Blog\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Editor.js strips every tag from a block tool's output on save unless the
 * tool declares a `sanitize` config. The FAQ tool shipped without one, so a
 * link in an answer was dropped in the browser before the server, which allows
 * it, ever saw it. This guards the declaration in the source and in the built
 * bundle the site actually loads.
 */
final class FaqToolSanitizeTest extends TestCase
{
    private const ROOT = __DIR__.'/../..';

    public function test_faq_tool_source_keeps_links_in_answers(): void
    {
        $js = (string) file_get_contents(self::ROOT.'/resources/js/editor/tools/faq.js');

        $this->assertStringContainsString('static get sanitize()', $js);
        $this->assertMatchesRegularExpression('/answer:\s*\{[^}]*a:\s*\{\s*href:\s*true\s*\}/s', $js);
        $this->assertMatchesRegularExpression('/question:\s*\{\s*\}/', $js);
    }

    public function test_built_editor_bundle_carries_the_faq_sanitize_config(): void
    {
        $bundle = (string) file_get_contents(self::ROOT.'/dist/blog-editor.js');

        $this->assertMatchesRegularExpression(
            '/sanitize\(\)\{return\{items:\{question:\{\},answer:\{[^}]*a:\{href:!0\}/',
            $bundle,
            'dist/blog-editor.js is stale: run npm run build.',
        );
    }
}
