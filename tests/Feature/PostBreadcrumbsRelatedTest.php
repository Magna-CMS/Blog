<?php

declare(strict_types=1);

/**
 * The visible breadcrumb trail on posts and listings, and "You may also
 * like" under a post (1.7.0): the trail is the same crumbs the
 * BreadcrumbList is built from, and related posts rank by shared tags, then
 * category, then date, inside the listing visibility rule.
 */

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Magna\Plugins\PluginManager;
use Magna\Seo\Contracts\ResolvesSubjectsByPath;
use Magna\Testing\PluginTestCase;
use MagnaCms\Blog\Archives\BlogCrumbs;
use MagnaCms\Blog\Archives\RelatedPosts;
use MagnaCms\Blog\Enums\PostStatus;
use MagnaCms\Blog\Enums\PostVisibility;
use MagnaCms\Blog\Models\Category;
use MagnaCms\Blog\Models\Post;
use MagnaCms\Blog\Models\Tag;

uses(PluginTestCase::class);

beforeEach(function (): void {
    skipWithoutDevPlugin('magna-cms/pages');
    skipWithoutDevPlugin('magna-cms/seo');
    if (! interface_exists(ResolvesSubjectsByPath::class)) {
        test()->markTestSkipped('Needs Magna SEO 1.3 (path resolution).');
    }

    app(PluginManager::class)->enable('magna-cms/pages');
    $this->enablePlugin('magna-cms/seo');
    $this->enablePlugin('magna-cms/blog');
    $this->app['env'] = 'production';

    Storage::fake('public');
});

function trailPost(string $title, int $daysAgo, ?Category $category = null, array $tags = [], array $attributes = []): Post
{
    $post = Post::create(array_merge([
        'title' => $title,
        'slug' => str($title)->slug()->toString(),
        'locale' => 'en',
        'excerpt' => 'About '.$title.'.',
        'content' => ['blocks' => [['type' => 'paragraph', 'data' => ['text' => 'Body']]]],
        'status' => PostStatus::Published,
        'visibility' => PostVisibility::Public,
        'category_id' => $category?->id,
        'published_at' => now()->subDays($daysAgo),
    ], $attributes));

    foreach ($tags as $tag) {
        $post->tags()->attach($tag->id);
    }

    return $post;
}

/** @return list<string> the trail's crumb texts, in order */
function visibleTrail(string $html): array
{
    preg_match('#<nav class="magna-blog-breadcrumbs"[^>]*>(.*?)</nav>#s', $html, $nav);
    preg_match_all('#<li>\s*<(?:a|span)[^>]*>(.*?)</(?:a|span)>#s', $nav[1] ?? '', $crumbs);

    return array_map(fn (string $text): string => html_entity_decode(trim($text)), $crumbs[1]);
}

/** @return list<string> the related cards' titles, in order */
function relatedTitles(string $html): array
{
    preg_match('#<section class="post-related">(.*?)</section>#s', $html, $section);
    preg_match_all('#class="magna-blog-posts__title"[^>]*>\s*(.*?)\s*<#s', $section[1] ?? '', $titles);

    return array_map(fn (string $text): string => html_entity_decode(trim($text)), $titles[1]);
}

it('shows a post the same trail its BreadcrumbList names, the page itself unlinked', function (): void {
    trailPost('Filing GSTR-1', 1, Category::create(['name' => 'GST', 'slug' => 'gst']));

    $html = (string) $this->get('/blog/filing-gstr-1')->assertOk()->getContent();

    expect(visibleTrail($html))->toBe(['Home', 'Blog', 'GST', 'Filing GSTR-1'])
        ->and($html)->toContain('<nav class="magna-blog-breadcrumbs" aria-label="Breadcrumb">')
        ->toContain('<a href="/blog/category/gst">GST</a>')
        ->toContain('<span aria-current="page">Filing GSTR-1</span>');

    // The trail sits before the article, never inside it.
    expect(strpos($html, 'magna-blog-breadcrumbs'))->toBeLessThan(strpos($html, '<article class="magna-blog-post">'));

    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $scripts);
    $crumbs = collect($scripts[1])->flatMap(fn (string $json): array => json_decode($json, true)['@graph'] ?? [])
        ->firstWhere('@type', 'BreadcrumbList')['itemListElement'];

    expect(array_column($crumbs, 'name'))->toBe(visibleTrail($html));
});

it('trails a tag listing Home › Blog › the listing', function (): void {
    $tag = Tag::create(['name' => 'Offline billing', 'slug' => 'offline-billing']);
    trailPost('Billing without internet', 1, null, [$tag]);

    $html = (string) $this->get('/blog/tag/offline-billing')->assertOk()->getContent();

    expect(visibleTrail($html))->toBe(['Home', 'Blog', 'Posts tagged “Offline billing”'])
        ->and($html)->toContain('<a href="/blog">Blog</a>');
});

it('ranks related posts by shared tags, then category, then date — never the post itself', function (): void {
    $gst = Category::create(['name' => 'GST', 'slug' => 'gst']);
    $other = Category::create(['name' => 'Shops', 'slug' => 'shops']);
    [$billing, $offline, $khata] = [
        Tag::create(['name' => 'Billing', 'slug' => 'billing']),
        Tag::create(['name' => 'Offline', 'slug' => 'offline']),
        Tag::create(['name' => 'Khata', 'slug' => 'khata']),
    ];

    $post = trailPost('The post', 10, $gst, [$billing, $offline]);
    trailPost('Two shared tags', 9, $other, [$billing, $offline]);
    trailPost('One shared tag', 8, $other, [$billing]);
    trailPost('Same category only', 7, $gst, [$khata]);
    trailPost('Newest unrelated', 1, $other, [$khata]);
    trailPost('Older unrelated', 2, $other);
    trailPost('Private one', 1, $gst, [$billing, $offline], ['visibility' => PostVisibility::Private]);

    $html = (string) $this->get('/blog/the-post')->assertOk()->getContent();

    expect(relatedTitles($html))->toBe(['Two shared tags', 'One shared tag', 'Same category only', 'Newest unrelated'])
        ->and($html)->toContain('You may also like');

    expect(strpos($html, 'post-related'))->toBeGreaterThan(strpos($html, '</article>'));
});

it('falls back to the newest posts when nothing is shared, and shows nothing when the post is alone', function (): void {
    $alone = trailPost('Only post', 3);

    expect((string) $this->get('/blog/only-post')->assertOk()->getContent())->not->toContain('post-related');

    trailPost('Newer post', 1);

    expect(relatedTitles((string) $this->get('/blog/only-post')->getContent()))->toBe(['Newer post'])
        ->and(app(RelatedPosts::class)->for($alone, 'en'))->toHaveCount(1);
});

it('gives a related post without an image its generated cover, and one with an image its image', function (): void {
    Storage::disk('public')->putFileAs('blog', UploadedFile::fake()->image('cover.jpg', 1200, 675), 'cover.jpg');
    trailPost('The post', 5);
    trailPost('With image', 2, null, [], ['featured_image' => 'blog/cover.jpg']);
    trailPost('Without image', 1);

    $cards = RelatedPosts::asCards(app(RelatedPosts::class)->for(Post::where('slug', 'the-post')->firstOrFail(), 'en'));

    expect($cards[0])->toHaveKey('cover')->not->toHaveKey('image')
        ->and($cards[0]['cover'])->toContain('linear-gradient')
        ->and($cards[1]['image'])->toBe(Storage::disk('public')->url('blog/cover.jpg'))
        ->and($cards[1])->not->toHaveKey('cover');
});

it('names Home and the related heading in the reader\'s language, and keeps Blog in English', function (): void {
    expect(BlogCrumbs::label('home', 'ml'))->toBe('ഹോം')
        ->and(BlogCrumbs::label('home', 'hi'))->toBe('होम')
        ->and(BlogCrumbs::label('blog', 'ta'))->toBe('Blog')
        ->and(__('blog::frontend.related.heading', [], 'kn'))->toBe('ಇದನ್ನೂ ಓದಿ')
        ->and(BlogCrumbs::label('home', 'fr'))->toBe('Home');
});
