<?php

declare(strict_types=1);

namespace MagnaCms\Blog\Http\Controllers;

use Illuminate\Http\Response;
use MagnaCms\Blog\Feed\RssFeed;

/**
 * Serves the blog's RSS feed. Public and sessionless: it shows nothing a
 * guest could not read on the site, and a shared cache may keep it briefly.
 */
final class FeedController
{
    public function __invoke(RssFeed $feed): Response
    {
        return response($feed->render(), 200, [
            'Content-Type' => 'application/rss+xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=600',
        ]);
    }
}
