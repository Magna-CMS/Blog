{{-- Byline and date under a listed post. --}}
@if ($item['author'] || $item['date'])
    <p class="archive-meta">
        @if ($item['author'])
            <span class="archive-meta__author">{{ $item['author'] }}</span>
        @endif
        @if ($item['author'] && $item['date'])
            <span class="archive-meta__dot" aria-hidden="true">·</span>
        @endif
        @if ($item['date'])
            <time datetime="{{ $item['date']->toAtomString() }}">{{ $item['date']->format('j M Y') }}</time>
        @endif
    </p>
@endif
