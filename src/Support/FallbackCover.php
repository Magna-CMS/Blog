<?php

declare(strict_types=1);

namespace MagnaCms\Blog\Support;

/**
 * The cover a post shows when it has no featured image: a gradient, worked
 * out from the post's category and slug, so a listing of imageless posts
 * still reads as a grid of cards rather than a column of text — with no
 * file to upload, store or serve.
 *
 * Deterministic on purpose. The hue comes from the category (posts in one
 * category share a colour family, which is how a reader learns the
 * sections), nudged by the slug (so two cards side by side are not twins).
 * The same post renders the same cover on every request, every server and
 * every cache, and a page cache never has to vary on it.
 *
 * The result is an inline style, because a cover must look right on a site
 * whose theme knows nothing about it, and on pages (the listings) that load
 * no blog stylesheet. Themes restyle it through the `.featured--fallback`
 * hook; the colours are exposed as `--fallback-from` / `--fallback-to` so a
 * theme can reuse them rather than override them.
 */
final class FallbackCover
{
    /**
     * @return array{hue: int, style: string}
     */
    public static function for(?string $category, string $slug): array
    {
        $base = self::hash($category !== null && $category !== '' ? $category : $slug) % 360;
        $hue = ($base + (self::hash($slug) % 41) - 20 + 360) % 360;
        $to = ($hue + 38) % 360;

        $from = "hsl({$hue} 52% 34%)";
        $end = "hsl({$to} 58% 20%)";

        return [
            'hue' => $hue,
            'style' => "--fallback-from:{$from};--fallback-to:{$end};aspect-ratio:16/9;"
                ."background:radial-gradient(circle at 82% 18%,hsl({$to} 70% 62% / .45),transparent 55%),"
                ."linear-gradient(135deg,{$from},{$end})",
        ];
    }

    private static function hash(string $value): int
    {
        return crc32(strtolower(trim($value)));
    }
}
