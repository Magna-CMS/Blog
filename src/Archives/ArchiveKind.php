<?php

declare(strict_types=1);

namespace MagnaCms\Blog\Archives;

/**
 * The public post listings the blog serves: its front listing and one per
 * category, tag and author. Each value is also the route parameter its
 * frontend page captures (`blog/category/{category}`), so a captured route
 * names its own kind.
 */
enum ArchiveKind: string
{
    case Index = 'index';
    case Category = 'category';
    case Tag = 'tag';
    case Author = 'author';
}
