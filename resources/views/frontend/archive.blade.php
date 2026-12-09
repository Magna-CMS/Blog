{{--
    A public post listing (front listing, category, tag or author), in the
    site layout's main slot. Markup only: ArchivePageProvider resolves
    everything shown here, so this view never queries.

    Class hooks for themes: .magna-blog-archive wraps it; .archive-title and
    .archive-description head it; each post is an <article class="archive-item">
    with .archive-item__title, .archive-item__meta, .archive-item__summary and
    an optional .archive-item__image; .archive-pagination holds the
    rel=prev / rel=next links.
--}}
<section class="magna-blog-archive">
    <header>
        <h1 class="archive-title">{{ $archive->title }}</h1>
        @if ($archive->description)
            <p class="archive-description">{{ $archive->description }}</p>
        @endif
    </header>

    @forelse ($items as $item)
        <article class="archive-item">
            @if ($item['image'])
                <a href="{{ $item['url'] }}" tabindex="-1" aria-hidden="true">
                    <img class="archive-item__image" src="{{ $item['image'] }}" alt="" loading="lazy">
                </a>
            @endif
            <h2 class="archive-item__title"><a href="{{ $item['url'] }}">{{ $item['title'] }}</a></h2>
            <div class="archive-item__meta">
                @if ($item['author'])
                    <span class="who">{{ $item['author'] }}</span>
                @endif
                @if ($item['date'])
                    <time datetime="{{ $item['date']->toAtomString() }}">{{ $item['date']->format('j M Y') }}</time>
                @endif
            </div>
            @if ($item['summary'])
                <p class="archive-item__summary">{{ $item['summary'] }}</p>
            @endif
        </article>
    @empty
        <p class="archive-empty">No posts yet.</p>
    @endforelse

    @if ($pagination->hasPages())
        <nav class="archive-pagination" aria-label="Pages">
            @if ($pagination->previousUrl())
                <a class="archive-pagination__prev" href="{{ $pagination->previousUrl() }}" rel="prev">← Newer posts</a>
            @endif
            <span class="archive-pagination__current">Page {{ $pagination->page }} of {{ $pagination->lastPage }}</span>
            @if ($pagination->nextUrl())
                <a class="archive-pagination__next" href="{{ $pagination->nextUrl() }}" rel="next">Older posts →</a>
            @endif
        </nav>
    @endif

    <p class="archive-feed"><a href="{{ $feedUrl }}" type="application/rss+xml">RSS feed</a></p>
</section>
