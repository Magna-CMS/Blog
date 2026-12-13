{{--
    A public post listing (front listing, category, tag or author), in the
    site layout's main slot. Markup only: ArchivePageProvider resolves
    everything shown here, so this view never queries.

    Class hooks for themes: .magna-blog-archive wraps it; .archive-title and
    .archive-description head it; each post is an <article class="archive-item">
    with .archive-item__title, .archive-item__meta, .archive-item__summary and
    an optional .archive-item__image; .archive-pagination holds the
    rel=prev / rel=next links; nav.magna-blog-breadcrumbs (a category, tag or
    author listing) comes first, before the header.

    With the front page layout set to Magazine, the front listing renders
    frontend.partials.archive-magazine instead — its hooks are listed there.
--}}
@if ($magazine ?? false)
    @include('blog::frontend.partials.archive-magazine')
@else
<section class="magna-blog-archive">
    @include('blog::frontend.partials.breadcrumbs')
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
                    <img class="archive-item__image" src="{{ $item['image'] }}" alt="{{ $item['title'] }}" width="1200" height="675" loading="lazy" decoding="async">
                </a>
            @elseif ($item['cover'] ?? null)
                <a href="{{ $item['url'] }}" tabindex="-1" aria-hidden="true">
                    @include('blog::frontend.partials.archive-cover', ['class' => 'archive-item__image'])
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

    @include('blog::frontend.partials.archive-pagination')

    <p class="archive-feed"><a href="{{ $feedUrl }}" type="application/rss+xml">RSS feed</a></p>
</section>
@endif
