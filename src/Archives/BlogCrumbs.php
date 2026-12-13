<?php

declare(strict_types=1);

namespace MagnaCms\Blog\Archives;

use Magna\Frontend\LocaleUrls;
use MagnaCms\Blog\Models\Category;
use MagnaCms\Blog\Models\Post;
use MagnaCms\Blog\Support\PostLocales;

/**
 * The blog's breadcrumb trails, in the visitor's language: Home › Blog, then
 * the listing when it is not the front one, then the post. One source for
 * both the trail a visitor sees and the BreadcrumbList a search engine
 * reads, so the two can never name different places.
 *
 * URLs are site-relative; the last crumb is the page itself and carries
 * none. The two fixed labels come from the `blog::frontend` strings, which
 * a site can override for its own wording.
 */
final class BlogCrumbs
{
    public function __construct(
        private readonly PostArchives $archives,
        private readonly LocaleUrls $locales,
    ) {}

    /**
     * Home › Blog, then the listing itself when it is not the front one. The
     * listing's own crumb is linked only when something follows it.
     *
     * @return list<array{name: string, url: ?string}>
     */
    public function forArchive(PostArchive $archive, string $locale, bool $linkLast = false): array
    {
        $index = $this->archives->index();
        $indexIsLast = $archive->kind === ArchiveKind::Index;

        $crumbs = [
            ['name' => self::label('home', $locale), 'url' => $this->locales->urlFor($locale, '/')],
            [
                'name' => self::label('blog', $locale),
                'url' => $indexIsLast && ! $linkLast ? null : $this->archives->url($index, $locale),
            ],
        ];

        if (! $indexIsLast) {
            $crumbs[] = ['name' => $archive->title, 'url' => $linkLast ? $this->archives->url($archive, $locale) : null];
        }

        return $crumbs;
    }

    /**
     * Home › Blog › the post's category, when it has one › the post.
     *
     * @return list<array{name: string, url: ?string}>
     */
    public function forPost(Post $post): array
    {
        $category = $post->getRelationValue('category');
        $parent = $category instanceof Category ? $this->archives->forCategory($category) : $this->archives->index();
        $locale = app(PostLocales::class)->servedIn($post->locale);

        return [
            ...$this->forArchive($parent, $locale, linkLast: true),
            ['name' => (string) $post->title, 'url' => null],
        ];
    }

    /** A fixed label in the locale, the site's base wording when it has none. */
    public static function label(string $key, string $locale): string
    {
        return (string) __('blog::frontend.breadcrumbs.'.$key, [], $locale);
    }
}
