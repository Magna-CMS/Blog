{{--
    Lead stories: an ordered list that a theme lays out as a horizontal
    scroll-snap strip. With scripting off it is still every story, reachable
    by swipe, scroll or Tab; archive-slider-script adds the previous / next
    and dot controls, which ship hidden so they never show without it.
--}}
@php($count = count($lead))
<section class="archive-lead" aria-roledescription="carousel" aria-label="Top stories" data-blog-slider>
    <div class="archive-lead__viewport">
        <ol class="archive-lead__track" id="archive-lead-track" data-blog-slider-track>
            @foreach ($lead as $item)
                <li class="archive-lead__slide" id="archive-lead-{{ $loop->iteration }}" aria-roledescription="slide" aria-label="{{ $loop->iteration }} of {{ $count }}">
                    <article class="archive-lead__story">
                        @if ($item['image'])
                            <a class="archive-lead__media" href="{{ $item['url'] }}" tabindex="-1" aria-hidden="true">
                                <img class="archive-lead__image" src="{{ $item['image'] }}" alt="{{ $item['title'] }}" width="1200" height="675"
                                     @if ($loop->first) fetchpriority="high" @else loading="lazy" decoding="async" @endif>
                            </a>
                        @elseif ($item['cover'] ?? null)
                            <a class="archive-lead__media" href="{{ $item['url'] }}" tabindex="-1" aria-hidden="true">
                                @include('blog::frontend.partials.archive-cover', ['class' => 'archive-lead__image'])
                            </a>
                        @endif
                        <div class="archive-lead__body">
                            @if ($item['category'] && $item['category_url'])
                                <a class="archive-kicker" href="{{ $item['category_url'] }}">{{ $item['category'] }}</a>
                            @endif
                            <h2 class="archive-lead__title"><a href="{{ $item['url'] }}">{{ $item['title'] }}</a></h2>
                            @if ($item['summary'])
                                <p class="archive-lead__summary">{{ $item['summary'] }}</p>
                            @endif
                            @include('blog::frontend.partials.archive-meta')
                        </div>
                    </article>
                </li>
            @endforeach
        </ol>
    </div>

    @if ($count > 1)
        <div class="archive-lead__controls" data-blog-slider-controls hidden>
            <button type="button" class="archive-lead__prev" data-blog-slider-prev aria-controls="archive-lead-track" aria-label="Previous story"><span aria-hidden="true">←</span></button>
            <div class="archive-lead__dots">
                @foreach ($lead as $item)
                    <button type="button" class="archive-lead__dot" data-blog-slider-dot aria-label="Show story {{ $loop->iteration }}: {{ $item['title'] }}" @if ($loop->first) aria-current="true" @endif></button>
                @endforeach
            </div>
            <button type="button" class="archive-lead__next" data-blog-slider-next aria-controls="archive-lead-track" aria-label="Next story"><span aria-hidden="true">→</span></button>
        </div>
        @include('blog::frontend.partials.archive-slider-script')
    @endif
</section>
