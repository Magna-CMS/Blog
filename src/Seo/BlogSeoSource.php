<?php

declare(strict_types=1);

namespace MagnaCms\Blog\Seo;

use DateTimeImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Magna\Frontend\FrontendPageRegistry;
use Magna\Frontend\LocaleUrls;
use Magna\Frontend\Pagination;
use Magna\Seo\Contracts\ProvidesFeeds;
use Magna\Seo\Contracts\ResolvesSubjectsByPath;
use Magna\Seo\Contracts\SeoSubjectSource;
use Magna\Seo\Enums\SubjectType;
use Magna\Seo\Subjects\SeoAuthor;
use Magna\Seo\Subjects\SeoCrumb;
use Magna\Seo\Subjects\SeoImage;
use Magna\Seo\Subjects\SeoSubject;
use Magna\Users\User;
use MagnaCms\Blog\Archives\ArchiveKind;
use MagnaCms\Blog\Archives\PostArchive;
use MagnaCms\Blog\Archives\PostArchives;
use MagnaCms\Blog\Feed\RssFeed;
use MagnaCms\Blog\Frontend\ArchiveFrontendPages;
use MagnaCms\Blog\Frontend\PostFrontendPage;
use MagnaCms\Blog\Models\Category;
use MagnaCms\Blog\Models\Post;
use MagnaCms\Blog\Models\Series;
use MagnaCms\Blog\Support\PostLocales;
use MagnaCms\Blog\Support\PostPermalink;
use MagnaCms\Blog\Support\PublicPostLookup;

/**
 * Maps the blog into the SEO subject model — the whole of the blog↔SEO
 * integration surface for sitemaps, scans, llms.txt and every rendered blog
 * head. Blog registers this into the SEO source registry from
 * BlogPlugin::boot(), guarded by class_exists, so the blog plugin never
 * hard-depends on SEO: this class is autoloaded only when the SEO plugin is
 * present, and referencing the Magna\Seo\* types below is therefore safe.
 *
 * Two kinds of subject:
 *
 *  - a post, as a BlogPosting: headline, dates, author (linked to their
 *    listing), featured image, category as articleSection, tags as keywords,
 *    series as isPartOf. Its own SEO overrides (title, description, …) live in
 *    magna_seo_meta and are applied by the SEO meta pipeline;
 *  - a listing (/blog, a category, tag or author), as a CollectionPage — the
 *    front listing also as a Blog — self-canonical per page, with rel
 *    prev/next.
 *
 * Both are in the sitemap (page 1 of each listing) and both answer
 * subjectForPath(), which is how Magna Pages, drawing a blog URL it knows
 * nothing about, gets the right head. The path is resolved through the same
 * frontend-page registry and the same post lookup the page itself uses, so
 * the head can never describe a page the site would refuse to serve.
 */
final class BlogSeoSource implements ProvidesFeeds, ResolvesSubjectsByPath, SeoSubjectSource
{
    /** What build() reads off a post, eager-loaded wherever posts are mapped in bulk. */
    private const RELATIONS = ['author:id,name', 'category:id,name,slug', 'tags:id,name,slug', 'series:id,title,slug'];

    public function handle(): string
    {
        return 'blog';
    }

    public function label(): string
    {
        return 'Blog';
    }

    public function resolve(string $id): ?SeoSubject
    {
        $permalink = PostPermalink::fromSettings();
        $post = $this->posts()->where('slug', $id)->first();

        return $post === null ? null : $this->build($post, $permalink);
    }

    public function chunk(callable $callback, int $size = 500): void
    {
        $permalink = PostPermalink::fromSettings();

        $this->posts()
            ->chunk($size, function ($posts) use ($callback, $permalink): void {
                $subjects = [];
                foreach ($posts as $post) {
                    $subjects[] = $this->build($post, $permalink);
                }
                $callback($subjects);
            });

        // The listings, in the fallback locale: page 1 of each is the URL a
        // crawler should know; later pages are reached by rel=next.
        $locale = app(LocaleUrls::class)->fallback();
        $listings = [];
        foreach (app(PostArchives::class)->all($locale) as $archive) {
            $listings[] = $this->archiveSubject($archive, $locale, 1);
        }
        $callback($listings);
    }

    public function modelClass(): string
    {
        return Post::class;
    }

    public function subjectForPath(string $path, int $page = 1): ?SeoSubject
    {
        $locales = app(LocaleUrls::class);
        ['locale' => $prefix, 'path' => $bare] = $locales->split($path);

        $match = app(FrontendPageRegistry::class)->resolve($bare);
        if ($match === null) {
            return null;
        }

        $locale = $locales->effective($prefix);

        if ($match->page->name === PostFrontendPage::NAME) {
            $post = app(PublicPostLookup::class)->find($match->params, $locale, self::RELATIONS);

            return $post === null ? null : $this->build($post, PostPermalink::fromSettings());
        }

        if (ArchiveFrontendPages::owns($match->page->name)) {
            $archive = app(PostArchives::class)->forParams($match->params, $locale);

            return $archive === null ? null : $this->archiveSubject($archive, $locale, $page);
        }

        return null;
    }

    /**
     * @return list<array{title: string, url: string}>
     */
    public function feeds(): array
    {
        return [['title' => 'Blog RSS feed', 'url' => url(RssFeed::PATH)]];
    }

    /**
     * Live public posts, with everything build() reads eager-loaded.
     *
     * @return Builder<Post>
     */
    private function posts(): Builder
    {
        return Post::query()->live()->public()->with(self::RELATIONS);
    }

    private function build(Post $post, PostPermalink $permalink): SeoSubject
    {
        $post->loadMissing(self::RELATIONS);

        return new SeoSubject(
            key: 'blog:'.$post->slug,
            type: SubjectType::Article,
            url: url($permalink->url($post)),
            title: $post->title,
            locale: $post->locale,
            indexable: $post->isPubliclyVisible(),
            updatedAt: DateTimeImmutable::createFromInterface($post->updated_at ?? now()),
            plainText: $post->plainText(),
            excerpt: $post->summary(),
            publishedAt: $post->published_at !== null
                ? DateTimeImmutable::createFromInterface($post->published_at)
                : null,
            alternates: $this->alternates($post, $permalink),
            images: $this->images($post),
            breadcrumbs: $this->postCrumbs($post),
            author: $this->author($post),
            raw: $this->postRaw($post),
            modelId: (string) $post->getKey(),
        );
    }

    /**
     * Section, keywords and series for the BlogPosting node, the feed for the
     * head's RSS alternate.
     *
     * @return array<string, mixed>
     */
    private function postRaw(Post $post): array
    {
        $raw = [
            'schema_type' => 'BlogPosting',
            'keywords' => array_values($post->tags->pluck('name')->filter()->all()),
            'feeds' => $this->feeds(),
        ];

        $category = $post->getRelationValue('category');
        if ($category instanceof Category) {
            $raw['article_section'] = (string) $category->name;
        }

        $series = $post->getRelationValue('series');
        if ($series instanceof Series) {
            $raw['series'] = ['name' => (string) $series->title];
        }

        return $raw;
    }

    private function author(Post $post): ?SeoAuthor
    {
        $author = $post->getRelationValue('author');
        if (! $author instanceof User || trim((string) $author->name) === '') {
            return null;
        }

        $locale = app(PostLocales::class)->servedIn($post->locale);

        return new SeoAuthor(
            name: (string) $author->name,
            url: url(app(PostArchives::class)->authorUrl($author, $locale)),
        );
    }

    /**
     * One page of a listing. Its URL is that page's own, so every page is
     * self-canonical; its neighbours are rel prev/next; the front listing
     * names the posts on the page for its Blog node.
     */
    private function archiveSubject(PostArchive $archive, string $locale, int $page): SeoSubject
    {
        $archives = app(PostArchives::class);
        $perPage = PostArchives::perPage();
        $pagination = new Pagination($page, $perPage, $archives->count($archive, $locale), $archives->url($archive, $locale));
        $page = min($page, $pagination->lastPage);

        $raw = [
            'collection_type' => $archive->kind === ArchiveKind::Index ? 'Blog' : 'CollectionPage',
            'pagination' => [
                'prev' => $pagination->previousUrl() !== null ? url($pagination->previousUrl()) : null,
                'next' => $pagination->nextUrl() !== null ? url($pagination->nextUrl()) : null,
            ],
            'feeds' => $this->feeds(),
        ];

        $images = [];
        if ($archive->kind === ArchiveKind::Index) {
            $items = $archives->items($archive, $locale, $pagination->offset(), $perPage);
            $raw['items'] = array_map(
                static fn (array $item): array => ['title' => $item['title'], 'url' => url($item['url'])],
                $items,
            );

            // The newest post's cover is the listing's share image: what a
            // link to the blog should look like is what the blog leads with.
            foreach ($items as $item) {
                if ($item['image'] !== null) {
                    $images[] = new SeoImage(url: $item['image'], alt: $item['title']);
                    break;
                }
            }
        }

        $newest = $archives->posts($archive, $locale)->reorder()->latest('updated_at')->value('updated_at');

        return new SeoSubject(
            key: 'blog:archive:'.$archive->path.($page > 1 ? ':'.$page : ''),
            type: SubjectType::Archive,
            url: url($pagination->urlFor($page)),
            title: $page > 1 ? $archive->title.' — page '.$page : $archive->title,
            locale: str_replace('_', '-', $locale),
            indexable: true,
            updatedAt: $newest !== null ? new DateTimeImmutable((string) $newest) : new DateTimeImmutable,
            excerpt: $archive->description,
            images: $images,
            breadcrumbs: $this->archiveCrumbs($archive, $locale),
            raw: $raw,
        );
    }

    /**
     * Home › Blog, then the listing itself when it is not the front one. The
     * listing's own crumb is linked only when something follows it (a post's
     * trail): the last crumb is the page, and carries no link.
     *
     * @return list<SeoCrumb>
     */
    private function archiveCrumbs(PostArchive $archive, string $locale, bool $linkLast = false): array
    {
        $archives = app(PostArchives::class);
        $index = $archives->index();
        $crumbs = [new SeoCrumb('Home', url(app(LocaleUrls::class)->urlFor($locale, '/')))];

        if ($archive->kind !== ArchiveKind::Index) {
            $crumbs[] = new SeoCrumb($index->title, url($archives->url($index, $locale)));
        }

        $crumbs[] = new SeoCrumb($archive->title, $linkLast ? url($archives->url($archive, $locale)) : null);

        return $crumbs;
    }

    /**
     * Home › Blog › the post's category, when it has one › the post.
     *
     * @return list<SeoCrumb>
     */
    private function postCrumbs(Post $post): array
    {
        $archives = app(PostArchives::class);
        $category = $post->getRelationValue('category');
        $parent = $category instanceof Category ? $archives->forCategory($category) : $archives->index();

        return [
            ...$this->archiveCrumbs($parent, app(PostLocales::class)->servedIn($post->locale), linkLast: true),
            new SeoCrumb((string) $post->title),
        ];
    }

    /**
     * Sibling translations sharing this post's translation_group, as
     * locale => absolute URL (plus the post itself), for hreflang.
     *
     * @return array<string, string>
     */
    private function alternates(Post $post, PostPermalink $permalink): array
    {
        $alternates = [$post->locale => url($permalink->url($post))];

        if ($post->translation_group === null || $post->translation_group === '') {
            return $alternates;
        }

        // Every column the permalink pattern's tokens may read.
        $siblings = Post::query()->live()->public()
            ->when($permalink->usesCategory(), fn (Builder $query) => $query->with('category:id,slug'))
            ->where('translation_group', $post->translation_group)
            ->whereKeyNot($post->getKey())
            ->get(['id', 'locale', 'slug', 'published_at', 'created_at', 'category_id']);

        foreach ($siblings as $sibling) {
            $alternates[$sibling->locale] = url($permalink->url($sibling));
        }

        return $alternates;
    }

    /**
     * The featured image, as the post's share image. Its dimensions are read
     * from the file by SEO at render time.
     *
     * @return list<SeoImage>
     */
    private function images(Post $post): array
    {
        $path = is_string($post->featured_image) ? trim($post->featured_image) : '';
        if ($path === '') {
            return [];
        }

        return [new SeoImage(url: Storage::disk('public')->url($path), alt: $post->title)];
    }
}
