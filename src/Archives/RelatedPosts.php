<?php

declare(strict_types=1);

namespace MagnaCms\Blog\Archives;

use Illuminate\Database\Eloquent\Builder;
use MagnaCms\Blog\Models\Post;
use MagnaCms\Blog\Models\Tag;
use MagnaCms\Blog\Support\PostPermalink;

/**
 * The posts a reader of one post may want next, shown under it: the posts
 * sharing the most tags with it first, then those in its category, then the
 * newest. A post with nothing in common with any other still gets the newest
 * posts, so the section is never empty while the blog has other posts.
 *
 * Same visibility rule as every listing (PostArchives::constrainVisible):
 * live, public, no password, served in the reader's locale. Never the post
 * itself.
 */
final class RelatedPosts
{
    public const LIMIT = 4;

    public function __construct(private readonly PostArchives $archives) {}

    /**
     * @return list<array<string, mixed>> ArchiveItem rows, as PostArchives::item() builds them
     */
    public function for(Post $post, string $locale, int $limit = self::LIMIT): array
    {
        $tagIds = $post->relationLoaded('tags')
            ? $post->tags->modelKeys()
            : $post->tags()->pluck((new Tag)->getQualifiedKeyName())->all();

        $query = PostArchives::constrainVisible(Post::query(), $locale)
            ->whereKeyNot($post->getKey())
            ->with(PostArchives::ITEM_RELATIONS);

        if ($tagIds !== []) {
            $query->withCount(['tags as shared_tags' => fn (Builder $tags) => $tags->whereIn((new Tag)->getQualifiedKeyName(), $tagIds)])
                ->orderByDesc('shared_tags');
        }

        if ($post->category_id !== null) {
            $query->orderByRaw('CASE WHEN category_id = ? THEN 1 ELSE 0 END DESC', [(int) $post->category_id]);
        }

        $permalink = PostPermalink::fromSettings();

        return array_values($query->orderByDesc('published_at')->orderByDesc('id')->limit(max(1, $limit))->get()
            ->map(fn (Post $related): array => $this->archives->item($related, $permalink, $locale))
            ->all());
    }

    /**
     * The same posts in the blog-posts block's contract (title, url,
     * description, image, date as Y-m-d, plus `cover` — the generated cover's
     * inline style for a post with no image), so the section renders through
     * the theme's own card view and looks like every other post grid.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, string>>
     */
    public static function asCards(array $items): array
    {
        return array_map(static function (array $item): array {
            $card = ['title' => (string) $item['title'], 'url' => (string) $item['url']];

            if (($item['summary'] ?? null) !== null && $item['summary'] !== '') {
                $card['description'] = (string) $item['summary'];
            }
            if (($item['image'] ?? null) !== null) {
                $card['image'] = (string) $item['image'];
            } elseif (($item['cover'] ?? null) !== null) {
                $card['cover'] = (string) $item['cover'];
            }
            if ($item['date'] ?? null) {
                $card['date'] = $item['date']->format('Y-m-d');
            }

            return $card;
        }, $items);
    }
}
