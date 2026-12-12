<?php

declare(strict_types=1);

/**
 * The front listing's magazine layout (Blog settings → Front page) with
 * Magna Pages and Magna SEO installed: lead stories, a section per category,
 * the latest grid, the paging that never repeats a post, the bounded query
 * cost of the sections, and the head the listing and its posts get —
 * settings-driven title and description, share image, BreadcrumbList.
 *
 * Needs all three plugins in the checkout; skips, loudly, otherwise.
 */

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Magna\Auth\Role;
use Magna\Content\EntryManager;
use Magna\Plugins\PluginManager;
use Magna\Seo\Contracts\ResolvesSubjectsByPath;
use Magna\Testing\PluginTestCase;
use Magna\Users\User;
use MagnaCms\Blog\Archives\MagazineFront;
use MagnaCms\Blog\Enums\PostStatus;
use MagnaCms\Blog\Enums\PostVisibility;
use MagnaCms\Blog\Models\Category;
use MagnaCms\Blog\Models\Post;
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
    $this->app['env'] = 'production';

    Storage::fake('public');
    Cache::flush();
});

function magazineSettings(string $layout = 'magazine', int $perPage = 8): void
{
    $settings = BlogSettings::get();
    $settings->front_layout = $layout;
    $settings->posts_per_page = $perPage;
    $settings->front_title = 'Lekha Journal';
    $settings->front_description = 'GST, billing and khata guides for Indian shops.';
    $settings->save();
}

function magazinePost(string $title, int $daysAgo, ?Category $category = null, array $attributes = []): Post
{
    return Post::create(array_merge([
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
}

/** @return array<string, array<string, mixed>> */
function magazineGraph(string $html): array
{
    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches);

    $nodes = [];
    foreach ($matches[1] as $json) {
        foreach (json_decode($json, true)['@graph'] ?? [] as $node) {
            $nodes[is_array($node['@type']) ? implode(',', $node['@type']) : $node['@type']] = $node;
        }
    }

    return $nodes;
}

it('keeps the plain list when the layout is left at its default', function (): void {
    magazinePost('Only post', 1);

    $html = (string) $this->get('/blog')->assertOk()->getContent();

    expect($html)->toContain('<article class="archive-item">')
        ->not->toContain('magna-blog-archive--magazine')
        ->not->toContain('data-blog-slider');
});

it('lays out page one as lead stories, category sections and the latest grid', function (): void {
    magazineSettings();
    $gst = Category::create(['name' => 'GST', 'slug' => 'gst', 'description' => 'Filing made plain.']);
    $khata = Category::create(['name' => 'Khata', 'slug' => 'khata']);

    foreach (range(1, 10) as $n) {
        magazinePost("Story {$n}", $n, $n % 2 === 0 ? $gst : $khata);
    }
    magazinePost('Unpublished draft', 0, $gst, ['status' => PostStatus::Draft, 'published_at' => null]);
    magazinePost('Members only', 0, $gst, ['visibility' => PostVisibility::Private]);

    $html = (string) $this->get('/blog')->assertOk()->getContent();

    expect(substr_count($html, '<h1'))->toBe(1)
        ->and($html)->toContain('<h1 class="archive-title">Lekha Journal</h1>')
        ->toContain('GST, billing and khata guides for Indian shops.')
        ->not->toContain('Unpublished draft')
        ->not->toContain('Members only');

    // Lead: the five newest, in order, as slides.
    preg_match('#<ol class="archive-lead__track".*?</ol>#s', $html, $lead);
    preg_match_all('#<h2 class="archive-lead__title"><a href="/blog/([a-z0-9-]+)">#', $lead[0], $slides);
    expect($slides[1])->toBe(['story-1', 'story-2', 'story-3', 'story-4', 'story-5'])
        ->and($lead[0])->toContain('<a class="archive-kicker" href="/blog/category/khata">Khata</a>');

    // Sections: freshest category first, each with its own newest four.
    preg_match_all('#<h2 class="archive-section__title" id="archive-section-\d"><a href="(/blog/category/[a-z]+)">#', $html, $sections);
    expect($sections[1])->toBe(['/blog/category/khata', '/blog/category/gst'])
        ->and($html)->toContain('Filing made plain.');

    preg_match('#<section class="archive-section" aria-labelledby="archive-section-2">.*?</section>#s', $html, $gstSection);
    preg_match_all('#<h3 class="archive-card__title"><a href="/blog/([a-z0-9-]+)">#', $gstSection[0], $gstPosts);
    expect($gstPosts[1])->toBe(['story-2', 'story-4', 'story-6', 'story-8']);

    // Latest: the rest of page one (posts 6–8 of eight per page), and a way on.
    preg_match('#<section class="archive-latest".*?</section>#s', $html, $latest);
    preg_match_all('#<h3 class="archive-card__title"><a href="/blog/([a-z0-9-]+)">#', $latest[0], $rest);
    expect($rest[1])->toBe(['story-6', 'story-7', 'story-8'])
        ->and($html)->toContain('<a class="archive-pagination__next" href="/blog?page=2" rel="next">');
});

it('serves later pages as the plain grid, starting where page one ended', function (): void {
    magazineSettings(perPage: 4);
    foreach (range(1, 6) as $n) {
        magazinePost("Story {$n}", $n);
    }

    $html = (string) $this->get('/blog?page=2')->assertOk()->getContent();

    preg_match_all('#<h3 class="archive-card__title"><a href="/blog/([a-z0-9-]+)">#', $html, $cards);
    expect($cards[1])->toBe(['story-5', 'story-6'])
        ->and($html)->toContain('<span class="archive-title__page"> — page 2</span>')
        ->not->toContain('data-blog-slider')
        ->not->toContain('archive-section')
        ->toContain('<a class="archive-pagination__prev" href="/blog" rel="prev">');
});

it('loads the largest image eagerly and every other one lazily, all with dimensions', function (): void {
    magazineSettings();
    $category = Category::create(['name' => 'Guides', 'slug' => 'guides']);
    foreach (range(1, 7) as $n) {
        magazinePost("Story {$n}", $n, $category, ['featured_image' => "blog/cover-{$n}.jpg"]);
    }

    $html = (string) $this->get('/blog')->assertOk()->getContent();

    preg_match_all('#<img [^>]+>#', $html, $images);
    $first = array_shift($images[0]);

    expect($first)->toContain('class="archive-lead__image"')->toContain('fetchpriority="high"')
        ->toContain('width="1200" height="675"')->not->toContain('loading="lazy"');

    foreach (array_filter($images[0], fn (string $img): bool => str_contains($img, 'archive-')) as $image) {
        expect($image)->toContain('loading="lazy"')->toContain('width="1200" height="675"')->not->toContain('fetchpriority');
    }
});

it('ships the slider controls hidden, for the script to reveal', function (): void {
    magazineSettings();
    magazinePost('First', 1);
    magazinePost('Second', 2);

    $html = (string) $this->get('/blog')->assertOk()->getContent();

    expect($html)->toContain('<div class="archive-lead__controls" data-blog-slider-controls hidden>')
        ->and(substr_count($html, '<script type="module">'))->toBe(1);
});

it('loads every category section in the same number of queries, however many there are', function (): void {
    $author = User::factory()->create(['name' => 'Ada']);
    $queriesFor = function (int $categories) use ($author): int {
        Post::query()->forceDelete();
        foreach (range(1, $categories) as $c) {
            $category = Category::query()->firstOrCreate(['slug' => "c{$c}"], ['name' => "C{$c}"]);
            foreach (range(1, 5) as $p) {
                magazinePost("C{$c} post {$p}", $p, $category, ['slug' => "c{$c}-p{$p}", 'author_id' => $author->id]);
            }
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $sections = app(MagazineFront::class)->sections('en');
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        expect($sections)->toHaveCount(min($categories, MagazineFront::SECTIONS))
            ->and($sections[0]['items'])->toHaveCount(MagazineFront::SECTION_POSTS)
            ->and($sections[0]['items'][0]['author'])->toBe('Ada');

        return $count;
    };

    expect($queriesFor(2))->toBe($queriesFor(6));
});

it('gives the front listing its settings title, description, share image and breadcrumb', function (): void {
    magazineSettings();
    Storage::disk('public')->putFileAs('blog', UploadedFile::fake()->image('lead.jpg', 1200, 675), 'lead.jpg');
    magazinePost('Lead story', 1, null, ['featured_image' => 'blog/lead.jpg']);

    $html = (string) $this->get('/blog')->assertOk()->getContent();
    $graph = magazineGraph($html);

    expect($html)->toContain('<title>Lekha Journal')
        ->toContain('<meta name="description" content="GST, billing and khata guides for Indian shops.">')
        ->toContain('<meta property="og:image" content="'.Storage::disk('public')->url('blog/lead.jpg').'">')
        ->and($graph)->toHaveKeys(['Blog', 'BreadcrumbList'])
        ->and(array_column($graph['BreadcrumbList']['itemListElement'], 'name'))->toBe(['Home', 'Lekha Journal']);
});

it('trails a post through its category in the BreadcrumbList', function (): void {
    magazineSettings();
    magazinePost('Filing GSTR-1', 1, Category::create(['name' => 'GST', 'slug' => 'gst']));

    $crumbs = magazineGraph((string) $this->get('/blog/filing-gstr-1')->assertOk()->getContent())['BreadcrumbList']['itemListElement'];

    expect(array_column($crumbs, 'name'))->toBe(['Home', 'Lekha Journal', 'GST', 'Filing GSTR-1'])
        ->and(array_column($crumbs, 'item'))->toBe(['http://localhost', 'http://localhost/blog', 'http://localhost/blog/category/gst']);
});

it('keeps the structured data of posts and listings when a published page shadows /blog', function (): void {
    // Lekha's case: an editor's own page at /blog takes the front listing,
    // and must take nothing else — every post and every other listing is
    // still the blog's, with the blog's subject in the head.
    $gst = Category::create(['name' => 'GST', 'slug' => 'gst']);
    magazinePost('Filing GSTR-1', 2, $gst);

    $role = Role::factory()->create();
    $role->grant('panel.access', 'pages.content', 'pages.layout', 'pages.publish');
    $author = User::factory()->create();
    $author->assignRole($role);
    $manager = app(EntryManager::class);
    $entry = $manager->create('page', [
        'title' => 'Our blog', 'slug' => 'blog',
        'blocks_data' => [[
            'id' => 'sec-sh', 'type' => 'section', 'settings' => [],
            'columns' => [[
                'id' => 'col-sh', 'span' => 12, 'settings' => [],
                'blocks' => [['id' => 'blk-sh', 'block' => 'heading', 'settings' => [], 'data' => ['text' => 'Editor front page']]],
            ]],
        ]],
    ], $author->id);
    $manager->publish($entry, actorId: $author->id);

    expect((string) $this->get('/blog')->assertOk()->getContent())->toContain('Editor front page');

    $post = magazineGraph((string) $this->get('/blog/filing-gstr-1')->assertOk()->getContent());
    expect($post)->toHaveKeys(['BlogPosting', 'BreadcrumbList'])
        ->and(array_column($post['BreadcrumbList']['itemListElement'], 'name'))->toBe(['Home', 'Blog', 'GST', 'Filing GSTR-1']);

    expect(magazineGraph((string) $this->get('/blog/category/gst')->assertOk()->getContent()))
        ->toHaveKey('BreadcrumbList');
});
