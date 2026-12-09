<?php

declare(strict_types=1);

namespace MagnaCms\Blog\Archives;

/**
 * One public post listing: what it is, what it is called and where it lives.
 * Built by PostArchives, read by the archive page, the SEO bridge and the
 * sitemap — it carries no posts, only what selects them.
 */
final readonly class PostArchive
{
    /**
     * @param  string  $path  Site-relative path WITHOUT a locale prefix (`/blog/tag/php`).
     * @param  string|null  $filter  What narrows the posts: the category id, tag slug or author id.
     */
    public function __construct(
        public ArchiveKind $kind,
        public string $title,
        public string $path,
        public ?string $description = null,
        public ?string $filter = null,
        public ?string $slug = null,
    ) {}
}
