<?php

declare(strict_types=1);

/**
 * The generated cover a post shows when it has no featured image — in the
 * post page and in every listing — and the post page's tag links. The cover
 * is markup only (FallbackCover's inline gradient), so it renders on a site
 * whose theme knows nothing about it, and is the same on every request.
 *
 * Needs the Pages dev plugin, which serves both pages; skips otherwise.
 */

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Magna\Plugins\PluginManager;
use Magna\Testing\PluginTestCase;
use MagnaCms\Blog\Enums\PostStatus;
use MagnaCms\Blog\Enums\PostVisibility;
use MagnaCms\Blog\Models\Category;
use MagnaCms\Blog\Models\Post;
use MagnaCms\Blog\Models\Tag;
use MagnaCms\Blog\Support\FallbackCover;

uses(PluginTestCase::class);

beforeEach(function (): void {
    skipWithoutDevPlugin('magna-cms/pages');
    app(PluginManager::class)->enable('magna-cms/pages');
    $this->enablePlugin('magna-cms/blog');

    Storage::fake('public');
    Cache::flush();
});

function coverPost(string $slug, ?Category $category, ?string $image = null): Post
{
    return Post::create([
        'title' => ucfirst($slug),
        'slug' => $slug,
        'locale' => 'en',
        'content' => ['blocks' => [['type' => 'paragraph', 'data' => ['text' => 'Body']]]],
        'status' => PostStatus::Published,
        'visibility' => PostVisibility::Public,
        'category_id' => $category?->id,
        'featured_image' => $image,
        'published_at' => now()->subDay(),
    ]);
}

it('gives a post with no featured image a labelled generated cover', function (): void {
    $gst = Category::create(['name' => 'GST', 'slug' => 'gst']);
    coverPost('filing-gstr-1', $gst);

    $html = (string) $this->get('/blog/filing-gstr-1')->assertOk()->getContent();
    $style = FallbackCover::for('gst', 'filing-gstr-1')['style'];

    expect($html)->toContain('<div class="featured featured--fallback" style="'.e($style).'" aria-hidden="true">')
        ->and($html)->toContain('<span class="featured__label">GST</span>')
        ->and($html)->not->toContain('<img class="featured"');
});

it('shows the real image, and no generated cover, when the post has one', function (): void {
    coverPost('with-image', null, 'blog/cover.jpg');

    $html = (string) $this->get('/blog/with-image')->assertOk()->getContent();

    expect($html)->toContain('<img class="featured" src="'.Storage::disk('public')->url('blog/cover.jpg').'"')
        ->and($html)->not->toContain('featured--fallback');
});

it('covers only the imageless posts in a listing', function (): void {
    $gst = Category::create(['name' => 'GST', 'slug' => 'gst']);
    coverPost('no-image', $gst);
    coverPost('has-image', $gst, 'blog/has.jpg');

    $html = (string) $this->get('/blog')->assertOk()->getContent();

    expect(substr_count($html, 'featured--fallback'))->toBe(1)
        ->and($html)->toContain(e(FallbackCover::for('gst', 'no-image')['style']))
        ->and($html)->toContain('src="'.Storage::disk('public')->url('blog/has.jpg').'"');
});

it('keeps one category in one colour family and every cover stable', function (): void {
    $first = FallbackCover::for('gst', 'filing-gstr-1');

    expect(FallbackCover::for('gst', 'filing-gstr-1'))->toBe($first)
        // The slug nudges the hue by at most 20° either side of the category's.
        ->and(abs((($first['hue'] - FallbackCover::for('gst', 'e-invoicing')['hue'] + 540) % 360) - 180))->toBeLessThanOrEqual(40)
        // Without a category the slug alone decides.
        ->and(FallbackCover::for(null, 'x')['style'])->toBe(FallbackCover::for('', 'x')['style']);
});

it('links each tag to its listing as a chip', function (): void {
    $post = coverPost('tagged', null);
    $post->tags()->attach(Tag::create(['name' => 'GST billing', 'slug' => 'gst-billing'])->id);

    $html = (string) $this->get('/blog/tagged')->assertOk()->getContent();

    expect($html)->toContain('<ul class="post-tags" aria-label="Tags">')
        ->and($html)->toMatch('#<li><a class="post-tags__tag" href="[^"]*/blog/tag/gst-billing" rel="tag">GST billing</a></li>#');
});
