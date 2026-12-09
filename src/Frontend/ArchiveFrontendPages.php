<?php

declare(strict_types=1);

namespace MagnaCms\Blog\Frontend;

use Magna\Frontend\FrontendPage;
use MagnaCms\Blog\Archives\ArchiveKind;
use MagnaCms\Blog\Archives\PostArchives;

/**
 * The public listings, mounted by Magna Pages inside the site's layout shell
 * like the post page: the front listing at /blog, and one listing per
 * category, tag and author beneath it. Without Pages they are inert data.
 *
 * Each parameterized path captures the parameter its ArchiveKind names, so
 * one provider serves all four. They must be registered BEFORE the post page:
 * parameterized pages match in registration order, and a three-segment post
 * pattern (`/blog/{year}/{slug}`) would otherwise claim /blog/tag/php.
 */
final class ArchiveFrontendPages
{
    /**
     * @return list<FrontendPage>
     */
    public static function make(): array
    {
        $base = trim(PostArchives::BASE, '/');

        $pages = [new FrontendPage(
            path: $base,
            name: 'blog.archive',
            title: 'Blog',
            view: 'blog::frontend.archive',
            controller: ArchivePageProvider::class,
        )];

        foreach ([ArchiveKind::Category, ArchiveKind::Tag, ArchiveKind::Author] as $kind) {
            $pages[] = new FrontendPage(
                path: $base.'/'.$kind->value.'/{'.$kind->value.'}',
                name: 'blog.archive.'.$kind->value,
                title: 'Blog '.$kind->value,
                view: 'blog::frontend.archive',
                menuVisible: false,
                controller: ArchivePageProvider::class,
            );
        }

        return $pages;
    }

    /** Whether a frontend page name is one of these listings. */
    public static function owns(string $pageName): bool
    {
        return $pageName === 'blog.archive' || str_starts_with($pageName, 'blog.archive.');
    }
}
