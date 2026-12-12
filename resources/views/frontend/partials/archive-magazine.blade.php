{{--
    The front listing as a magazine (Blog settings → Front page layout).
    Markup only; ArchivePageProvider and MagazineFront resolve everything.

    Page 1: lead stories ($lead, a scroll-snap carousel that works with
    scripting off), one section per category ($sections), then the rest of
    the page's posts ($items). Later pages: the grid of $items alone. The
    posts across $lead and $items are exactly the page's posts, in order, so
    the rel=prev / rel=next pages never repeat one.

    Class hooks for themes:
      .magna-blog-archive--magazine  the wrapper (with .magna-blog-archive)
      .archive-header, .archive-title, .archive-description
      .archive-lead[data-blog-slider]  .archive-lead__viewport, __track,
          __slide, __story, __media, __image, __body, __title, __summary,
          __controls (hidden until the script runs), __prev, __next, __dots,
          __dot[aria-current]; .is-enhanced once the script has run
      .archive-section  __header, __title, __more, __description
      .archive-latest  __title
      .archive-grid, .archive-card  __media, __image, __body, __title,
          __summary
      .archive-kicker (the category link), .archive-meta  __author, __dot
      .archive-pagination, .archive-feed

    Images carry width and height in the 16:9 share-image ratio, so a theme
    that frames them at that ratio (object-fit: cover) never shifts layout;
    the first lead image is fetched eagerly at high priority, as the page's
    largest paint, and every other image lazily.
--}}
<div class="magna-blog-archive magna-blog-archive--magazine">
    <header class="archive-header">
        <h1 class="archive-title">{{ $archive->title }}@if ($pagination->page > 1)<span class="archive-title__page"> — page {{ $pagination->page }}</span>@endif</h1>
        @if ($archive->description)
            <p class="archive-description">{{ $archive->description }}</p>
        @endif
    </header>

    @if ($lead !== [])
        @include('blog::frontend.partials.archive-lead')
    @endif

    @foreach ($sections as $section)
        @include('blog::frontend.partials.archive-section', ['section' => $section, 'index' => $loop->iteration])
    @endforeach

    @if ($items !== [])
        <section class="archive-latest" aria-labelledby="archive-latest-title">
            <h2 class="archive-latest__title" id="archive-latest-title">{{ $pagination->page > 1 ? 'Older posts' : 'More stories' }}</h2>
            <div class="archive-grid">
                @foreach ($items as $item)
                    @include('blog::frontend.partials.archive-card', ['item' => $item, 'showCategory' => true])
                @endforeach
            </div>
        </section>
    @elseif ($lead === [])
        <p class="archive-empty">No posts yet.</p>
    @endif

    @include('blog::frontend.partials.archive-pagination')

    <p class="archive-feed"><a href="{{ $feedUrl }}" type="application/rss+xml">RSS feed</a></p>
</div>
