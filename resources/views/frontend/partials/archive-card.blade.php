{{--
    One post as a magazine card. The image link is a duplicate of the title
    link, so it is out of the tab order and hidden from assistive technology;
    its alt text is the title for image search, which reads it either way.
--}}
<article class="archive-card">
    @if ($item['image'])
        <a class="archive-card__media" href="{{ $item['url'] }}" tabindex="-1" aria-hidden="true">
            <img class="archive-card__image" src="{{ $item['image'] }}" alt="{{ $item['title'] }}" width="1200" height="675" loading="lazy" decoding="async">
        </a>
    @elseif ($item['cover'] ?? null)
        <a class="archive-card__media" href="{{ $item['url'] }}" tabindex="-1" aria-hidden="true">
            @include('blog::frontend.partials.archive-cover', ['class' => 'archive-card__image'])
        </a>
    @endif
    <div class="archive-card__body">
        @if ($showCategory && $item['category'] && $item['category_url'])
            <a class="archive-kicker" href="{{ $item['category_url'] }}">{{ $item['category'] }}</a>
        @endif
        <h3 class="archive-card__title"><a href="{{ $item['url'] }}">{{ $item['title'] }}</a></h3>
        @if ($item['summary'])
            <p class="archive-card__summary">{{ $item['summary'] }}</p>
        @endif
        @include('blog::frontend.partials.archive-meta')
    </div>
</article>
