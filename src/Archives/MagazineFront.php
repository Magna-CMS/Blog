<?php

declare(strict_types=1);

namespace MagnaCms\Blog\Archives;

use MagnaCms\Blog\Models\Category;
use MagnaCms\Blog\Models\Post;
use MagnaCms\Blog\Settings\BlogSettings;
use MagnaCms\Blog\Support\PostPermalink;

/**
 * The front listing's magazine shape (Blog settings → Front page layout):
 * on its first page, the newest posts become lead stories, the categories
 * with the freshest posts each get a section of their own, and the rest of
 * the page stays the ordinary listing beneath them.
 *
 * The lead stories are cut from the page's own items rather than fetched
 * again, so pagination, the posts named in the Blog structured data and the
 * posts on screen stay the same set — page 2 starts where page 1's latest
 * grid ends, with nothing shown twice.
 *
 * Sections cost the same few queries however many there are: one ranks the
 * categories, one reads them, one loads each one's newest posts through a
 * window (`groupLimit`, what a limited eager load runs), and one loads those
 * posts' authors. Nothing here runs per category.
 *
 * @phpstan-import-type ArchiveItem from PostArchives
 *
 * @phpstan-type MagazineSection array{title: string, url: string, description: string|null, items: list<ArchiveItem>}
 */
final class MagazineFront
{
    /** Lead stories on the first page, at most. */
    public const LEAD_STORIES = 5;

    /** Category sections, freshest first. */
    public const SECTIONS = 6;

    /** Posts in each section. */
    public const SECTION_POSTS = 4;

    public function __construct(private readonly PostArchives $archives) {}

    /** Whether the front listing at this page is drawn as a magazine. */
    public function applies(PostArchive $archive): bool
    {
        return $archive->kind === ArchiveKind::Index
            && BlogSettings::get()->front_layout === 'magazine';
    }

    /**
     * A page's items, cut for the magazine: lead stories and sections on the
     * first page, the plain grid of items on every later one.
     *
     * @param  list<ArchiveItem>  $items
     * @return array{lead: list<ArchiveItem>, items: list<ArchiveItem>, sections: list<MagazineSection>}
     */
    public function compose(array $items, int $page, string $locale): array
    {
        if ($page > 1) {
            return ['lead' => [], 'items' => $items, 'sections' => []];
        }

        return [
            'lead' => array_slice($items, 0, self::LEAD_STORIES),
            'items' => array_slice($items, self::LEAD_STORIES),
            'sections' => $this->sections($locale),
        ];
    }

    /**
     * The categories with the most recently published visible posts, each
     * with its newest few.
     *
     * @return list<MagazineSection>
     */
    public function sections(string $locale): array
    {
        $ids = PostArchives::constrainVisible(Post::query(), $locale)
            ->whereNotNull('category_id')
            ->groupBy('category_id')
            ->orderByRaw('MAX(published_at) DESC')
            ->orderBy('category_id')
            ->limit(self::SECTIONS)
            ->pluck('category_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        if ($ids === []) {
            return [];
        }

        $categories = Category::query()->whereKey($ids)->get(['id', 'name', 'slug', 'description'])->keyBy('id');

        $query = PostArchives::constrainVisible(Post::query(), $locale)
            ->whereIn('category_id', $ids)
            ->with('author:id,name')
            ->orderByDesc('published_at')
            ->orderByDesc('id');

        // Newest few PER CATEGORY in one query: the window (ROW_NUMBER over
        // category_id) Eloquent uses for a limited eager load. A plain
        // limit() would cap the sections together instead.
        $query->getQuery()->groupLimit(self::SECTION_POSTS, 'blog_posts.category_id');
        $postsByCategory = $query->get()->groupBy('category_id');

        $permalink = PostPermalink::fromSettings();
        $sections = [];

        // In the order the first query ranked them: freshest category first.
        foreach ($ids as $id) {
            $category = $categories->get($id);
            if (! $category instanceof Category) {
                continue;
            }

            $archive = $this->archives->forCategory($category);
            $sections[] = [
                'title' => $archive->title,
                'url' => $this->archives->url($archive, $locale),
                'description' => $archive->description,
                'items' => array_values(($postsByCategory->get($id) ?? collect())->map(
                    fn (Post $post): array => $this->archives->item($post->setRelation('category', $category), $permalink, $locale),
                )->all()),
            ];
        }

        return $sections;
    }
}
