<?php

declare(strict_types=1);

/**
 * The blog's public surface with Magna Pages and Magna SEO installed: a post
 * page's <head> (BlogPosting, article tags, featured image as the share
 * image, the post's full SEO override), the listings (/blog, category, tag,
 * author — paginated, self-canonical, rel prev/next), the RSS feed, the
 * sitemap and llms.txt, and IndexNow on publish.
 *
 * Needs all three plugins in the checkout; skips, loudly, otherwise.
 */

use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Magna\Plugins\PluginManager;
use Magna\Seo\Contracts\ResolvesSubjectsByPath;
use Magna\Seo\Settings\SeoSettings;
use Magna\Seo\Support\SeoMetaRepository;
use Magna\Testing\PluginTestCase;
use Magna\Users\User;
use MagnaCms\Blog\Enums\PostStatus;
use MagnaCms\Blog\Enums\PostVisibility;
use MagnaCms\Blog\Models\Category;
use MagnaCms\Blog\Models\Post;
use MagnaCms\Blog\Models\Series;
use MagnaCms\Blog\Models\Tag;
use MagnaCms\Blog\Settings\BlogSettings;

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
    // Robots read "index" only in production.
    $this->app['env'] = 'production';

    Storage::fake('public');
    Cache::flush();

    $seo = SeoSettings::get();
    $seo->site_name = 'Acme';
    $seo->organization_name = 'Acme Studios';
    $seo->save();
});

function blogSeoAuthor(): User
{
    return User::factory()->create(['name' => 'Ada Lovelace']);
}

function blogSeoPost(array $attributes = []): Post
{
    return Post::create(array_merge([
        'title' => 'Hello public world',
        'slug' => 'hello',
        'locale' => 'en',
        'excerpt' => 'A short summary of the post.',
        'content' => ['blocks' => [['type' => 'paragraph', 'data' => ['text' => 'Body of the post']]]],
        'status' => PostStatus::Published,
        'visibility' => PostVisibility::Public,
        'published_at' => now()->subDay(),
    ], $attributes));
}

/** A post with everything the head can show: author, category, tags, series, a 1200×675 featured image. */
function blogSeoRichPost(): Post
{
    Storage::disk('public')->putFileAs('blog', UploadedFile::fake()->image('cover.jpg', 1200, 675), 'cover.jpg');

    $post = blogSeoPost([
        'author_id' => blogSeoAuthor()->id,
        'category_id' => Category::create(['name' => 'Guides', 'slug' => 'guides'])->id,
        'series_id' => Series::create(['title' => 'Getting started', 'slug' => 'getting-started'])->id,
        'featured_image' => 'blog/cover.jpg',
        'published_at' => '2026-11-01 09:00:00',
    ]);
    $post->tags()->sync([
        Tag::create(['name' => 'php', 'slug' => 'php'])->id,
        Tag::create(['name' => 'laravel', 'slug' => 'laravel'])->id,
    ]);

    return $post;
}

/**
 * The SEO head of a response, as its meta and link lines (JSON-LD apart).
 *
 * @return list<string>
 */
function blogSeoHeadLines(string $html): array
{
    preg_match_all('/<(?:meta (?:name|property)|link rel)="[^"]+"[^>]*>/', $html, $matches);

    return array_values(array_unique($matches[0]));
}

/**
 * Every JSON-LD node on the page, by @type.
 *
 * @return array<string, array<string, mixed>>
 */
function blogSeoGraph(string $html): array
{
    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches);

    $nodes = [];
    foreach ($matches[1] as $json) {
        $document = json_decode($json, true);
        foreach ($document['@graph'] ?? [] as $node) {
            $nodes[is_array($node['@type']) ? implode(',', $node['@type']) : $node['@type']] = $node;
        }
    }

    return $nodes;
}

it('gives a post page a full article head with its featured image as the share image', function (): void {
    $post = blogSeoRichPost();
    $image = Storage::disk('public')->url('blog/cover.jpg');

    $html = (string) $this->get('/blog/hello')->assertOk()->getContent();
    $lines = blogSeoHeadLines($html);

    // Snapshot of the tags that matter, verbatim.
    expect($lines)->toContain(
        '<link rel="canonical" href="http://localhost/blog/hello">',
        '<meta name="robots" content="index, follow">',
        '<meta name="description" content="A short summary of the post.">',
        '<meta property="og:type" content="article">',
        '<meta property="og:url" content="http://localhost/blog/hello">',
        '<meta property="og:image" content="'.$image.'">',
        '<meta property="og:image:width" content="1200">',
        '<meta property="og:image:height" content="675">',
        '<meta property="article:published_time" content="'.$post->published_at?->format('c').'">',
        '<meta property="article:author" content="http://localhost/blog/author/ada-lovelace">',
        '<meta property="article:section" content="Guides">',
        '<meta name="twitter:card" content="summary_large_image">',
        '<meta name="twitter:image" content="'.$image.'">',
        '<link rel="alternate" type="application/rss+xml" title="Blog RSS feed" href="http://localhost/blog/feed.xml">',
    );

    $graph = blogSeoGraph($html);
    expect($graph)->toHaveKeys(['BlogPosting', 'WebPage', 'ImageObject'])
        ->and($graph['BlogPosting']['headline'])->toBe('Hello public world')
        ->and($graph['BlogPosting']['datePublished'])->toBe($post->published_at?->format('c'))
        ->and($graph['BlogPosting']['author'])->toBe(['@type' => 'Person', 'name' => 'Ada Lovelace', 'url' => 'http://localhost/blog/author/ada-lovelace'])
        ->and($graph['BlogPosting']['articleSection'])->toBe('Guides')
        ->and($graph['BlogPosting']['keywords'])->toBe('php, laravel')
        ->and($graph['BlogPosting']['isPartOf'])->toBe(['@type' => 'CreativeWorkSeries', 'name' => 'Getting started'])
        ->and($graph['BlogPosting']['image'])->toBe(['@id' => 'http://localhost/blog/hello#primaryimage'])
        ->and($graph['ImageObject']['url'])->toBe($image)
        ->and($graph['ImageObject']['width'])->toBe(1200)
        ->and($graph['ImageObject']['height'])->toBe(675);
});

it('applies the post\'s full SEO override: title, canonical, robots, Open Graph and Twitter', function (): void {
    $post = blogSeoRichPost();

    app(SeoMetaRepository::class)->upsert(Post::class, (string) $post->id, [
        'title' => 'An override title',
        'description' => 'An override description.',
        'canonical_url' => 'https://elsewhere.test/original',
        'robots_index' => false,
        'robots_follow' => true,
        'og_title' => 'Shared title',
        'og_description' => 'Shared description.',
        'twitter_card' => 'summary',
        'twitter_title' => 'Tweeted title',
        'twitter_description' => 'Tweeted description.',
    ]);

    $html = (string) $this->get('/blog/hello')->assertOk()->getContent();

    expect($html)->toContain('<title>An override title</title>')
        ->and(blogSeoHeadLines($html))->toContain(
            '<link rel="canonical" href="https://elsewhere.test/original">',
            '<meta name="robots" content="noindex, follow">',
            '<meta name="description" content="An override description.">',
            '<meta property="og:title" content="Shared title">',
            '<meta property="og:description" content="Shared description.">',
            '<meta property="og:url" content="https://elsewhere.test/original">',
            '<meta name="twitter:card" content="summary">',
            '<meta name="twitter:title" content="Tweeted title">',
            '<meta name="twitter:description" content="Tweeted description.">',
        )
        ->and($html)->not->toContain('<link rel="canonical" href="http://localhost/blog/hello">')
        // Still an article: the override changes what is said, not what it is.
        ->and(blogSeoGraph($html))->toHaveKey('BlogPosting');
});

it('paginates the front listing, each page self-canonical with rel prev and next', function (): void {
    $settings = BlogSettings::get();
    $settings->posts_per_page = 2;
    $settings->save();

    foreach (range(1, 5) as $n) {
        blogSeoPost(['title' => "Post {$n}", 'slug' => "post-{$n}", 'published_at' => now()->subDays(10 - $n)]);
    }
    blogSeoPost(['title' => 'Secret draft', 'slug' => 'draft', 'status' => PostStatus::Draft, 'published_at' => null]);
    blogSeoPost(['title' => 'Members only', 'slug' => 'private', 'visibility' => PostVisibility::Private]);

    $first = (string) $this->get('/blog')->assertOk()->getContent();
    expect($first)->toContain('Post 5')->toContain('Post 4')->not->toContain('Post 3')
        ->not->toContain('Secret draft')->not->toContain('Members only')
        ->and(blogSeoHeadLines($first))->toContain('<link rel="canonical" href="http://localhost/blog">', '<link rel="next" href="http://localhost/blog?page=2">')
        ->and(implode("\n", blogSeoHeadLines($first)))->not->toContain('rel="prev"');

    $graph = blogSeoGraph($first);
    expect($graph)->toHaveKeys(['CollectionPage', 'Blog'])
        ->and(array_column($graph['Blog']['blogPost'], 'url'))->toBe(['http://localhost/blog/post-5', 'http://localhost/blog/post-4']);

    $second = (string) $this->get('/blog?page=2')->assertOk()->getContent();
    expect($second)->toContain('Post 3')->toContain('Post 2')->not->toContain('Post 5')
        ->and(blogSeoHeadLines($second))->toContain(
            '<link rel="canonical" href="http://localhost/blog?page=2">',
            '<link rel="prev" href="http://localhost/blog">',
            '<link rel="next" href="http://localhost/blog?page=3">',
        );

    $last = (string) $this->get('/blog?page=3')->assertOk()->getContent();
    expect($last)->toContain('Post 1')
        ->and(implode("\n", blogSeoHeadLines($last)))->not->toContain('rel="next"');

    $this->get('/blog?page=4')->assertNotFound();
});

it('serves category, tag and author listings of visible posts only', function (): void {
    $post = blogSeoRichPost();
    blogSeoPost(['title' => 'Unrelated', 'slug' => 'unrelated']);
    $empty = Category::create(['name' => 'Drafts only', 'slug' => 'drafts-only']);
    blogSeoPost(['title' => 'Hidden', 'slug' => 'hidden', 'category_id' => $empty->id, 'status' => PostStatus::Draft, 'published_at' => null]);

    foreach (['/blog/category/guides', '/blog/tag/php', '/blog/author/ada-lovelace'] as $path) {
        $html = (string) $this->get($path)->assertOk()->getContent();

        expect($html)->toContain($post->title)->not->toContain('Unrelated')
            ->and(blogSeoHeadLines($html))->toContain('<link rel="canonical" href="http://localhost'.$path.'">')
            ->and(blogSeoGraph($html))->toHaveKey('CollectionPage')->not->toHaveKey('Blog');
    }

    $this->get('/blog/category/drafts-only')->assertNotFound();
    $this->get('/blog/category/no-such-category')->assertNotFound();
    $this->get('/blog/tag/no-such-tag')->assertNotFound();
    $this->get('/blog/author/nobody')->assertNotFound();
});

it('publishes an RSS 2.0 feed of the latest twenty visible posts', function (): void {
    foreach (range(1, 25) as $n) {
        blogSeoPost([
            'title' => "Post {$n} & friends",
            'slug' => "post-{$n}",
            'published_at' => now()->subHours(100 - $n),
            'content' => ['blocks' => [['type' => 'paragraph', 'data' => ['text' => "Body {$n} with ]]> inside"]]]],
        ]);
    }
    blogSeoPost(['title' => 'Secret draft', 'slug' => 'draft', 'status' => PostStatus::Draft, 'published_at' => null]);

    $response = $this->get('/blog/feed.xml')->assertOk();
    expect((string) $response->headers->get('Content-Type'))->toStartWith('application/rss+xml');

    $previous = libxml_use_internal_errors(true);
    $xml = simplexml_load_string((string) $response->getContent());
    $errors = libxml_get_errors();
    libxml_use_internal_errors($previous);

    expect($errors)->toBe([])->and($xml)->not->toBeFalse();
    expect((string) $xml['version'])->toBe('2.0')
        ->and($xml->channel->item)->toHaveCount(20)
        ->and((string) $xml->channel->item[0]->title)->toBe('Post 25 & friends')
        ->and((string) $xml->channel->item[0]->link)->toBe('http://localhost/blog/post-25')
        ->and((string) $xml->channel->item[19]->title)->toBe('Post 6 & friends');

    $content = (string) $xml->channel->item[0]->children('http://purl.org/rss/1.0/modules/content/')->encoded;
    // Escaped in the XML, so a `]]>` in a body cannot end anything early.
    expect($content)->toContain('Body 25 with ]]> inside')
        ->and((string) $response->getContent())->not->toContain('Secret draft');
});

it('lists the listings in the sitemap and the blog with its feed in llms.txt', function (): void {
    blogSeoRichPost();

    $sitemap = (string) $this->get('/sitemap-blog.xml')->assertOk()->getContent();
    expect($sitemap)->toContain('<loc>http://localhost/blog/hello</loc>')
        ->toContain('<loc>http://localhost/blog</loc>')
        ->toContain('<loc>http://localhost/blog/category/guides</loc>')
        ->toContain('<loc>http://localhost/blog/tag/php</loc>')
        ->toContain('<loc>http://localhost/blog/author/ada-lovelace</loc>');

    $llms = (string) $this->get('/llms.txt')->assertOk()->getContent();
    expect($llms)->toContain("## Blog\n")
        ->toContain('- [Hello public world](http://localhost/blog/hello)')
        ->toContain('- [Blog RSS feed](http://localhost/blog/feed.xml)');
});

it('pings IndexNow when a scheduled post goes live and when a post is published by hand', function (): void {
    Http::fake(['api.indexnow.org/*' => Http::response('', 200)]);
    $seo = SeoSettings::get();
    $seo->indexnow_auto_submit = true;
    $seo->save();

    blogSeoPost(['slug' => 'scheduled', 'status' => PostStatus::Scheduled, 'published_at' => now()->subMinute()]);
    $draft = blogSeoPost(['slug' => 'by-hand', 'status' => PostStatus::Draft, 'published_at' => null]);
    Http::assertNothingSent();

    $this->artisan('blog:publish-scheduled')->assertSuccessful();

    Http::assertSent(fn (HttpRequest $request): bool => str_contains($request->url(), 'indexnow.org')
        && in_array('http://localhost/blog/scheduled', (array) $request['urlList'], true));

    $draft->update(['status' => PostStatus::Published, 'published_at' => now()]);

    Http::assertSent(fn (HttpRequest $request): bool => in_array('http://localhost/blog/by-hand', (array) $request['urlList'], true));
});
