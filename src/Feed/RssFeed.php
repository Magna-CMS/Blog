<?php

declare(strict_types=1);

namespace MagnaCms\Blog\Feed;

use Magna\Frontend\LocaleUrls;
use Magna\Settings\GeneralSettings;
use MagnaCms\Blog\Archives\PostArchives;
use MagnaCms\Blog\Http\Resources\DynamicBlockResolver;
use MagnaCms\Blog\Models\Post;
use MagnaCms\Blog\Support\BlockRenderer;
use MagnaCms\Blog\Support\PostPermalink;
use XMLWriter;

/**
 * The blog's RSS 2.0 feed: the latest live posts a visitor may see, newest
 * first, each with its full body as `content:encoded`.
 *
 * Same visibility rule as the front listing (PostArchives::posts), in the
 * site's fallback locale — the feed lives at one unprefixed URL. Bodies are
 * BlockRenderer output, the same markup the post page prints; XMLWriter
 * escapes it as text, so a body containing `]]>` or a stray `&` can never
 * make the document malformed.
 */
final class RssFeed
{
    /** Where the feed is served. */
    public const PATH = '/blog/feed.xml';

    /** How many posts it carries. */
    public const LIMIT = 20;

    public function __construct(
        private readonly PostArchives $archives,
        private readonly LocaleUrls $locales,
        private readonly DynamicBlockResolver $dynamic,
        private readonly BlockRenderer $renderer,
    ) {}

    public function render(): string
    {
        $locale = $this->locales->fallback();
        $permalink = PostPermalink::fromSettings();
        $with = ['author:id,name', 'category:id,name,slug', 'tags:id,name,slug'];

        $posts = $this->archives->posts($this->archives->index(), $locale)
            ->with($with)
            ->limit(self::LIMIT)
            ->get();

        $siteName = trim((string) GeneralSettings::get()->site_name);
        $title = $siteName !== '' ? $siteName.' — Blog' : 'Blog';

        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->setIndent(true);
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('rss');
        $xml->writeAttribute('version', '2.0');
        $xml->writeAttribute('xmlns:content', 'http://purl.org/rss/1.0/modules/content/');
        $xml->writeAttribute('xmlns:dc', 'http://purl.org/dc/elements/1.1/');
        $xml->writeAttribute('xmlns:atom', 'http://www.w3.org/2005/Atom');

        $xml->startElement('channel');
        $xml->writeElement('title', $title);
        $xml->writeElement('link', url(PostArchives::BASE));
        $xml->writeElement('description', 'The latest posts from '.($siteName !== '' ? $siteName : 'this site').'.');
        $xml->writeElement('language', str_replace('_', '-', $locale));
        $xml->startElement('atom:link');
        $xml->writeAttribute('href', url(self::PATH));
        $xml->writeAttribute('rel', 'self');
        $xml->writeAttribute('type', 'application/rss+xml');
        $xml->endElement();

        $newest = $posts->first();
        if ($newest instanceof Post) {
            $xml->writeElement('lastBuildDate', ($newest->updated_at ?? now())->toRfc2822String());
        }

        foreach ($posts as $post) {
            $this->item($xml, $post, url($permalink->url($post)));
        }

        $xml->endElement();
        $xml->endElement();
        $xml->endDocument();

        return $xml->outputMemory();
    }

    private function item(XMLWriter $xml, Post $post, string $link): void
    {
        $xml->startElement('item');
        $xml->writeElement('title', (string) $post->title);
        $xml->writeElement('link', $link);

        $xml->startElement('guid');
        $xml->writeAttribute('isPermaLink', 'true');
        $xml->text($link);
        $xml->endElement();

        $date = $post->published_at ?? $post->created_at;
        if ($date !== null) {
            $xml->writeElement('pubDate', $date->toRfc2822String());
        }

        $author = $post->author?->name;
        if (is_string($author) && $author !== '') {
            $xml->writeElement('dc:creator', $author);
        }

        $category = $post->getRelationValue('category');
        if ($category !== null) {
            $xml->writeElement('category', (string) $category->name);
        }
        foreach ($post->tags as $tag) {
            $xml->writeElement('category', (string) $tag->name);
        }

        $summary = $post->summary();
        if ($summary !== null) {
            $xml->writeElement('description', $summary);
        }

        $content = is_array($post->content) ? $post->content : ['blocks' => []];
        $xml->writeElement('content:encoded', $this->renderer->render($this->dynamic->resolve($content, $post)));

        $xml->endElement();
    }
}
