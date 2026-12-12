{{-- One category's newest posts on the magazine front page. --}}
<section class="archive-section" aria-labelledby="archive-section-{{ $index }}">
    <header class="archive-section__header">
        <h2 class="archive-section__title" id="archive-section-{{ $index }}"><a href="{{ $section['url'] }}">{{ $section['title'] }}</a></h2>
        <a class="archive-section__more" href="{{ $section['url'] }}">More in {{ $section['title'] }} <span aria-hidden="true">→</span></a>
    </header>
    @if ($section['description'])
        <p class="archive-section__description">{{ $section['description'] }}</p>
    @endif
    <div class="archive-grid">
        @foreach ($section['items'] as $item)
            @include('blog::frontend.partials.archive-card', ['item' => $item, 'showCategory' => false])
        @endforeach
    </div>
</section>
