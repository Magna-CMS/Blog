<?php

declare(strict_types=1);

namespace MagnaCms\Blog\Frontend;

use Magna\Frontend\FrontendPageDataProvider;
use Magna\Frontend\FrontendPageResult;
use Magna\Frontend\RenderContext;
use MagnaCms\Blog\Archives\BlogCrumbs;
use MagnaCms\Blog\Archives\MagazineFront;
use MagnaCms\Blog\Archives\PostArchives;
use MagnaCms\Blog\Blocks\DataSources\PostsSource;
use MagnaCms\Blog\Feed\RssFeed;
use MagnaCms\Blog\Models\Post;

/**
 * Resolves a public post listing — the front listing, or a category, tag or
 * author — and the page of it this request asks for (`?page=N`, the one
 * query string the page cache stores a response for).
 *
 * Null (the themed 404) for a category, tag or author with no post a visitor
 * may see; a page past the end is marked out of range on the render context,
 * which the router answers with a 404 rather than an empty listing.
 *
 * A guest's listing is offered to the page cache under `blog:posts`, which
 * every post write purges, and expires by itself when the next scheduled post
 * goes live.
 */
final class ArchivePageProvider implements FrontendPageDataProvider
{
    public function __construct(
        private readonly PostArchives $archives,
        private readonly MagazineFront $magazine,
        private readonly RenderContext $context,
        private readonly GuestCacheability $cacheability,
        private readonly BlogCrumbs $crumbs,
    ) {}

    /**
     * @param  array<string, string>  $params
     */
    public function resolve(array $params): ?FrontendPageResult
    {
        $locale = $this->context->locale();
        $archive = $this->archives->forParams($params, $locale);

        if ($archive === null) {
            return null;
        }

        $perPage = PostArchives::perPage();
        $pagination = $this->context->paginate($this->archives->count($archive, $locale), $perPage);
        $items = $pagination->isOutOfRange()
            ? []
            : $this->archives->items($archive, $locale, $pagination->offset(), $perPage);

        $magazine = $this->magazine->applies($archive);
        $layout = $magazine
            ? $this->magazine->compose($items, $pagination->page, $locale)
            : ['lead' => [], 'items' => $items, 'sections' => []];

        return new FrontendPageResult(
            data: [
                'archive' => $archive,
                'magazine' => $magazine,
                'crumbs' => $magazine ? [] : $this->crumbs->forArchive($archive, $locale),
                'crumbsLabel' => (string) __('blog::frontend.breadcrumbs.label', [], $locale),
                ...$layout,
                'pagination' => $pagination,
                'feedUrl' => RssFeed::PATH,
            ],
            title: $pagination->page > 1 ? $archive->title.' — page '.$pagination->page : $archive->title,
            metaDescription: $archive->description,
            cacheable: $this->cacheability->allows(),
            cacheTags: [PostsSource::CACHE_TAG],
            expiresAt: Post::nextGoLiveAt($locale),
        );
    }
}
