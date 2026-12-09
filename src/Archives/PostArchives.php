<?php

declare(strict_types=1);

namespace MagnaCms\Blog\Archives;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Magna\Frontend\LocaleUrls;
use Magna\Users\User;
use MagnaCms\Blog\Models\Category;
use MagnaCms\Blog\Models\Post;
use MagnaCms\Blog\Models\Tag;
use MagnaCms\Blog\Settings\BlogSettings;
use MagnaCms\Blog\Support\PostPermalink;

/**
 * The blog's public listings — /blog, /blog/category/{slug},
 * /blog/tag/{slug}, /blog/author/{slug} — and the one rule for which posts
 * each may show.
 *
 * SECURITY: every listing runs on the public render path for an anonymous
 * visitor, so the visibility filters in posts() are unconditional — live
 * (published and the date has arrived), public visibility, no password — and
 * a locale only ever narrows the set. A category, tag or author listing
 * with no such post in the locale does not exist (null), so a URL cannot be
 * used to learn that a private post's tag is there.
 *
 * An author has no slug of their own; theirs is their name, slugged
 * (`ada-lovelace`), or `author-{id}` when the name slugs to nothing. Two
 * authors whose names slug alike share a URL, and the first by id answers
 * it — a known limit until users carry a public handle.
 */
final class PostArchives
{
    /** Where every listing lives, whatever the post permalink pattern is. */
    public const BASE = '/blog';

    /** The longest page a listing serves, whatever the setting says. */
    private const MAX_PER_PAGE = 50;

    public function __construct(private readonly LocaleUrls $locales) {}

    /** Posts per listing page: the blog's setting, held to a sane range. */
    public static function perPage(): int
    {
        return max(1, min(self::MAX_PER_PAGE, BlogSettings::get()->posts_per_page));
    }

    public function index(): PostArchive
    {
        return new PostArchive(ArchiveKind::Index, 'Blog', self::BASE);
    }

    /**
     * The listing a frontend page's captured parameters name: `category`,
     * `tag` or `author`, or none for the front listing.
     *
     * @param  array<string, string>  $params
     */
    public function forParams(array $params, string $locale): ?PostArchive
    {
        foreach ([ArchiveKind::Category, ArchiveKind::Tag, ArchiveKind::Author] as $kind) {
            $slug = $params[$kind->value] ?? null;
            if (is_string($slug)) {
                return $slug === '' ? null : $this->find($kind, $slug, $locale);
            }
        }

        return $this->index();
    }

    /** A category, tag or author listing, when it has a post a visitor may see in the locale. */
    public function find(ArchiveKind $kind, string $slug, string $locale): ?PostArchive
    {
        $archive = match ($kind) {
            ArchiveKind::Index => $this->index(),
            ArchiveKind::Category => $this->category($slug),
            ArchiveKind::Tag => $this->tag($slug),
            ArchiveKind::Author => $this->author($slug, $locale),
        };

        if ($archive === null || $kind === ArchiveKind::Index) {
            return $archive;
        }

        return $this->posts($archive, $locale)->exists() ? $archive : null;
    }

    /**
     * Every listing with something to show in the locale — the front listing
     * always, then categories, tags and authors that have a visible post —
     * for the sitemap.
     *
     * @return list<PostArchive>
     */
    public function all(string $locale): array
    {
        $visible = fn (): Builder => $this->visiblePosts($locale);

        $archives = [$this->index()];

        $categories = Category::query()
            ->whereIn('id', $visible()->whereNotNull('category_id')->select('category_id'))
            ->orderBy('name')
            ->get();
        foreach ($categories as $category) {
            $archives[] = $this->categoryArchive($category);
        }

        $tags = Tag::query()
            ->whereHas('posts', fn (Builder $posts) => $posts->whereIn('blog_posts.id', $visible()->select('id')))
            ->orderBy('name')
            ->get();
        foreach ($tags as $tag) {
            $archives[] = $this->tagArchive($tag);
        }

        foreach ($this->authors($locale) as $author) {
            $archives[] = $this->authorArchive($author);
        }

        return $archives;
    }

    /**
     * The posts a listing shows, newest first.
     *
     * @return Builder<Post>
     */
    public function posts(PostArchive $archive, string $locale): Builder
    {
        $query = $this->visiblePosts($locale);

        match ($archive->kind) {
            ArchiveKind::Index => null,
            ArchiveKind::Category => $query->where('category_id', (int) $archive->filter),
            ArchiveKind::Tag => $query->withTag((string) $archive->filter),
            ArchiveKind::Author => $query->where('author_id', (string) $archive->filter),
        };

        return $query->orderByDesc('published_at')->orderByDesc('id');
    }

    /**
     * One page of a listing, shaped for the view and the feed of links in
     * structured data.
     *
     * @return list<array{title: string, url: string, summary: string|null, image: string|null, date: CarbonInterface|null, author: string|null}>
     */
    public function items(PostArchive $archive, string $locale, int $offset, int $limit): array
    {
        $permalink = PostPermalink::fromSettings();
        $with = ['author:id,name'];
        if ($permalink->usesCategory()) {
            $with[] = 'category:id,slug';
        }

        $items = [];
        foreach ($this->posts($archive, $locale)->with($with)->offset($offset)->limit($limit)->get() as $post) {
            $image = trim((string) ($post->featured_image ?? ''));

            $items[] = [
                'title' => (string) $post->title,
                'url' => $permalink->url($post),
                'summary' => $post->summary(),
                'image' => $image !== '' ? Storage::disk('public')->url($image) : null,
                'date' => $post->published_at ?? $post->created_at,
                'author' => $post->author?->name,
            ];
        }

        return $items;
    }

    /** How many posts a listing has in the locale. */
    public function count(PostArchive $archive, string $locale): int
    {
        return $this->posts($archive, $locale)->toBase()->getCountForPagination();
    }

    /** A listing's site-relative URL in the locale, `?page=N` past the first page. */
    public function url(PostArchive $archive, string $locale, int $page = 1): string
    {
        $url = $this->locales->urlFor($locale, $archive->path);

        return $page > 1 ? $url.'?page='.$page : $url;
    }

    /** The site-relative URL of an author's listing, for a byline link. */
    public function authorUrl(User $author, string $locale): string
    {
        return $this->url($this->authorArchive($author), $locale);
    }

    public static function authorSlug(User $author): string
    {
        $slug = Str::slug((string) $author->name);

        return $slug !== '' ? $slug : 'author-'.$author->getKey();
    }

    /** @return Builder<Post> */
    private function visiblePosts(string $locale): Builder
    {
        return Post::query()->live()->public()->whereNull('password')->servedIn($locale);
    }

    private function category(string $slug): ?PostArchive
    {
        $category = Category::query()->where('slug', $slug)->first();

        return $category instanceof Category ? $this->categoryArchive($category) : null;
    }

    private function tag(string $slug): ?PostArchive
    {
        $tag = Tag::query()->where('slug', $slug)->first();

        return $tag instanceof Tag ? $this->tagArchive($tag) : null;
    }

    private function author(string $slug, string $locale): ?PostArchive
    {
        foreach ($this->authors($locale) as $author) {
            if (self::authorSlug($author) === $slug) {
                return $this->authorArchive($author);
            }
        }

        return null;
    }

    /**
     * Authors with a visible post in the locale, oldest account first — the
     * order that decides who answers a shared slug.
     *
     * @return list<User>
     */
    private function authors(string $locale): array
    {
        return array_values(User::query()
            ->whereIn('id', $this->visiblePosts($locale)->whereNotNull('author_id')->select('author_id'))
            ->orderBy('id')
            ->get(['id', 'name'])
            ->all());
    }

    private function categoryArchive(Category $category): PostArchive
    {
        $description = trim((string) $category->description);

        return new PostArchive(
            ArchiveKind::Category,
            (string) $category->name,
            self::BASE.'/category/'.$category->slug,
            $description !== '' ? $description : null,
            (string) $category->id,
            (string) $category->slug,
        );
    }

    private function tagArchive(Tag $tag): PostArchive
    {
        return new PostArchive(
            ArchiveKind::Tag,
            'Posts tagged “'.$tag->name.'”',
            self::BASE.'/tag/'.$tag->slug,
            null,
            (string) $tag->slug,
            (string) $tag->slug,
        );
    }

    private function authorArchive(User $author): PostArchive
    {
        $slug = self::authorSlug($author);

        return new PostArchive(
            ArchiveKind::Author,
            'Posts by '.$author->name,
            self::BASE.'/author/'.$slug,
            null,
            (string) $author->getKey(),
            $slug,
        );
    }
}
