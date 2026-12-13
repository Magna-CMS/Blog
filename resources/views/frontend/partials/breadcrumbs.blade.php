{{--
    The visible breadcrumb trail: nav.magna-blog-breadcrumbs > ol > li, the
    current page last as span[aria-current=page]. Its crumbs are the same
    BlogCrumbs the BreadcrumbList structured data is built from. Rendered
    OUTSIDE the article / listing header, so a theme's `article > nav` or
    `header` rules never reach it.
--}}
@if (($crumbs ?? []) !== [])
    <nav class="magna-blog-breadcrumbs" aria-label="{{ $crumbsLabel ?? 'Breadcrumb' }}">
        <ol>
            @foreach ($crumbs as $crumb)
                <li>
                    @if ($crumb['url'] !== null && ! $loop->last)
                        <a href="{{ $crumb['url'] }}">{{ $crumb['name'] }}</a>
                    @else
                        <span aria-current="page">{{ $crumb['name'] }}</span>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>
@endif
