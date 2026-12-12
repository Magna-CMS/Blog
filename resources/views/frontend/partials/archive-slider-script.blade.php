{{--
    Progressive enhancement for .archive-lead: shows the controls, moves the
    strip a story at a time, keeps the current dot in step with whatever the
    reader swiped to, and answers the arrow keys. A module script runs after
    parsing, so it never blocks the first paint; it carries no comments,
    because a layout may minify inline scripts. No autoplay: nothing on the
    page moves unless the reader moves it.
--}}
@once
<script type="module">
for (const root of document.querySelectorAll('[data-blog-slider]')) {
    const track = root.querySelector('[data-blog-slider-track]');
    const controls = root.querySelector('[data-blog-slider-controls]');
    if (!track || !controls) continue;
    const slides = Array.from(track.children);
    const dots = Array.from(controls.querySelectorAll('[data-blog-slider-dot]'));
    if (slides.length < 2) continue;
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let current = 0;
    const mark = (index) => {
        current = index;
        dots.forEach((dot, i) => i === index ? dot.setAttribute('aria-current', 'true') : dot.removeAttribute('aria-current'));
    };
    const go = (index) => {
        const target = (index + slides.length) % slides.length;
        track.scrollTo({ left: slides[target].offsetLeft - slides[0].offsetLeft, behavior: reduced ? 'auto' : 'smooth' });
        mark(target);
    };
    controls.querySelector('[data-blog-slider-prev]')?.addEventListener('click', () => go(current - 1));
    controls.querySelector('[data-blog-slider-next]')?.addEventListener('click', () => go(current + 1));
    dots.forEach((dot, i) => dot.addEventListener('click', () => go(i)));
    root.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowLeft') { event.preventDefault(); go(current - 1); }
        if (event.key === 'ArrowRight') { event.preventDefault(); go(current + 1); }
    });
    if ('IntersectionObserver' in window) {
        const seen = new IntersectionObserver((entries) => {
            for (const entry of entries) {
                if (entry.isIntersecting) mark(slides.indexOf(entry.target));
            }
        }, { root: track, threshold: 0.6 });
        slides.forEach((slide) => seen.observe(slide));
    }
    controls.hidden = false;
    root.classList.add('is-enhanced');
}
</script>
@endonce
