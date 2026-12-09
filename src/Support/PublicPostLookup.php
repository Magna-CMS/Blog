<?php

declare(strict_types=1);

namespace MagnaCms\Blog\Support;

use MagnaCms\Blog\Models\Post;

/**
 * The post a public post-page request names, or null for anything a visitor
 * may not see: unknown slug, draft, scheduled, private or password-protected
 * (the live() + public() scopes), a post not served in the request's locale (a
 * French post answers at /fr/…, never at the bare path), and any path that is
 * not the post's canonical one. The last rule matters for multi-token patterns
 * — `/news/{year}/{slug}` would otherwise answer for every year, an endless
 * supply of duplicate URLs for one post.
 *
 * One rule for both readers of a post URL: the page that serves it and the SEO
 * source that describes it, so the head can never describe a post the page
 * would refuse.
 */
final class PublicPostLookup
{
    /**
     * @param  array<string, string>  $params  The post page's captured route parameters.
     * @param  list<string>  $with  Relations to eager-load on the post.
     */
    public function find(array $params, string $locale, array $with = []): ?Post
    {
        $slug = $params['slug'] ?? null;
        if (! is_string($slug) || $slug === '') {
            return null;
        }

        $permalink = PostPermalink::fromSettings();
        if ($permalink->usesCategory()) {
            $with[] = 'category:id,slug';
        }

        $post = Post::query()->live()->public()->servedIn($locale)->where('slug', $slug)->with(array_values(array_unique($with)))->first();

        if ($post === null || $permalink->for($post) !== $permalink->pathFromParams($params)) {
            return null;
        }

        return $post;
    }
}
