{{--
    The generated cover of a listed post with no featured image: a gradient
    (FallbackCover, inline so it shows on any theme) in place of the image,
    under the image's own class so a theme's frame and crop apply to it
    unchanged, with the category as its label.
--}}
<span class="{{ $class }} featured--fallback" style="{{ $item['cover'] }};display:block;width:100%;height:100%">
    @if ($item['category'])
        <span class="featured__label">{{ $item['category'] }}</span>
    @endif
</span>
