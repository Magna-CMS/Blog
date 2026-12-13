{{--
    "You may also like": section.post-related, a sibling after the article.
    The cards render through the blog-posts block view the active theme
    resolves (theme::blocks.blog-posts, then the plugin's own), so related
    posts look exactly like every other post grid on the site. Items carry
    the block's card contract plus `cover`, the generated cover's inline
    style, for a post with no image.
--}}
@if (($related ?? []) !== [])
    @php
        $relatedView = collect(['theme::blocks.blog-posts', 'magna::blocks.blog-posts'])->first(fn (string $view): bool => view()->exists($view));
    @endphp
    @if ($relatedView !== null)
        <section class="post-related">
            @include($relatedView, ['block' => ['type' => 'blog-posts', 'data' => ['heading' => $relatedHeading], '_resolved' => ['items' => $related]]])
        </section>
    @endif
@endif
