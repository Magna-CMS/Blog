{{-- Newer / older links for a listing; the head carries the matching rel=prev / rel=next. --}}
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
