{{--
    A published post, in the site layout's main slot (Magna Pages wraps it in
    .magna-frontend-page--content). Markup only: PostPageProvider resolves
    everything shown here, so this view never queries.

    The class hooks are a contract with themes, which style this page with
    CSS because they cannot override the view: <article> directly in the
    wrapper; .post-title, .post-meta (.who, .dot), .featured and .post-body
    as in the admin preview; .post-nav directly inside the article; the
    comments section (partials/comments) as a SIBLING after </article>, so
    a theme's `article > nav` rule never reaches it. The breadcrumb trail
    (partials/breadcrumbs, nav.magna-blog-breadcrumbs) comes BEFORE the
    article and the related posts (partials/related, section.post-related)
    after it, siblings for the same reason.

    A post with no featured image gets a generated cover instead:
    div.featured.featured--fallback (role-less, aria-hidden — it is
    decoration) carrying its gradient inline and the category name in
    .featured__label. Tags are links to their listings:
    ul.post-tags > li > a.post-tags__tag.

    $bodyHtml is BlockRenderer output: content sanitised by EditorJsSanitizer
    on save, every attribute escaped on render. Block class hooks a theme can
    style there: .faq[data-template] > details.faq__item > summary.faq__question
    + div.faq__answer; details.magna-details > summary + .magna-details__body;
    .cta (.cta--custom when the author picked a background) > h3.cta__title,
    div.cta__text, a.btn.cta__button; .callout.callout-{type}; .pullquote;
    .checklist; .gallery; .cover; .embed; .link-card; .footnotes.
--}}
@if ($stylesheet)
    <link rel="stylesheet" href="{{ $stylesheet }}">
@endif
@include('blog::frontend.partials.breadcrumbs')
<article class="magna-blog-post">
    <header>
        <h1 class="post-title">{{ $post->title }}</h1>
        <div class="post-meta">
            @if ($authorName)
                <span class="who">{{ $authorName }}</span>
                <span class="dot" aria-hidden="true">·</span>
            @endif
            @if ($publishedAt)
                <time datetime="{{ $publishedAt->toAtomString() }}">{{ $publishedAt->format('j M Y') }}</time>
                <span class="dot" aria-hidden="true">·</span>
            @endif
            <span class="reading-time">{{ $readingTime }} min read</span>
        </div>
    </header>

    @if ($featuredImage)
        <img class="featured" src="{{ $featuredImage }}" alt="{{ $post->title }}" fetchpriority="high">
    @elseif ($featuredFallback ?? null)
        <div class="featured featured--fallback" style="{{ $featuredFallback }}" aria-hidden="true">
            @if ($categoryName ?? null)
                <span class="featured__label">{{ $categoryName }}</span>
            @endif
        </div>
    @endif

    <div class="post-body">{!! $bodyHtml !!}</div>

    @if ($tags !== [])
        <ul class="post-tags" aria-label="Tags">
            @foreach ($tags as $tag)
                <li><a class="post-tags__tag" href="{{ $tag['url'] }}" rel="tag">{{ $tag['name'] }}</a></li>
            @endforeach
        </ul>
    @endif

    @if ($previous || $next)
        <nav class="post-nav" aria-label="More posts">
            @if ($previous)
                <a class="post-nav__prev" href="{{ $previous['url'] }}" rel="prev">← {{ $previous['title'] }}</a>
            @endif
            @if ($next)
                <a class="post-nav__next" href="{{ $next['url'] }}" rel="next">{{ $next['title'] }} →</a>
            @endif
        </nav>
    @endif
</article>
@include('blog::frontend.partials.related')
@if (($comments['visible'] ?? false) === true)
    @include('blog::frontend.partials.comments', ['comments' => $comments])
@endif
