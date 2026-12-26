# Changelog

All notable changes to Magna Blog are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.7.4] - 2026-12-26

### Security

- **The comments API now requires the signed `_ts` stamp.** A POST without it was accepted,
  which skipped the render-stamp bot check entirely. API clients fetch a stamp from
  `GET /api/v1/blog/posts/{slug}/comments/stamp` and send it back at least two seconds later.
- **The delivery API routes require a token with the `delivery` scope.** Posts, categories, tags and
  comments (including the stamp and submit endpoints) are guarded by `magna.api:delivery`, so a
  token without that scope is refused.

## [1.7.3] - 2026-12-14

### Fixed

- **The inline Link tool from 1.7.2 never reached the editor.** The editor only loads tools
  named in `blog.editor.tools`, and `inlineLink` was missing from that list, so links were
  still stripped on save outside paragraphs and FAQ answers. It is now enabled by default.
  Sites that publish their own copy of `config/blog.php` must add `'inlineLink'` to
  `editor.tools` themselves.

## [1.7.2] - 2026-12-14

### Fixed

- **Links were lost on save in most blocks, and there was no Link button.** The "Link" card
  block is registered under the name `link`, which replaced Editor.js's own inline link tool.
  With no inline tool allowing `<a>`, the editor stripped links from headings, lists, quotes,
  tables, callouts, CTAs, covers, details and footnotes before the post was sent, and the inline
  toolbar had no way to add one. A new inline link tool (`inlineLink`) puts the Link button back
  (select text, press it or Ctrl/Cmd+K, type a URL, Enter; press it on a linked word to remove
  the link) and lets `<a href>` survive the save in every block with an inline toolbar. Links
  already lost from saved posts must be added again.

## [1.7.1] - 2026-12-14

### Fixed

- **Links in FAQ answers were lost on save.** The FAQ editor tool declared no Editor.js
  `sanitize` config, so the editor stripped every tag from its output before the post was sent,
  even though the server allows links and inline formatting in answers. Answers now keep the
  same inline tags as a paragraph (links, bold, italic, underline, mark, code, line breaks);
  questions stay plain text. Posts saved before this release need their answer links added
  again.

## [1.7.0] - 2026-12-13

### Added

- **A visible breadcrumb trail** on posts (Home › Blog › category › post) and on category, tag
  and author listings, as `nav.magna-blog-breadcrumbs` before the article or the listing's
  header. It is built from the same crumbs as the BreadcrumbList structured data, so the two
  always name the same places; the page itself comes last, unlinked, with `aria-current`.
- **"You may also like"** under every post: four posts, ranked by shared tags, then the same
  category, then date, inside the same visibility rule as every listing, with the newest posts
  as the fallback. They render through the `blog-posts` block view the active theme resolves,
  so they look like every other post grid on the site. A post without an image shows its
  generated cover there too (`cover` in the card data; the plugin's own card view draws it).
- Public-page strings (`blog::frontend`) in English, Hindi, Kannada, Malayalam and Tamil: the
  trail's Home and the related-posts heading follow the reader's language.

### Changed

- The breadcrumb for the front listing reads **Blog** (`blog::frontend.breadcrumbs.blog`, which
  a site can override) instead of the listing's title, in the structured data as on the page.
- Links in a post to the site's own pages render without `rel="noopener noreferrer nofollow"`:
  the editor stamps every link with it on save, which told search engines to ignore a post's
  internal links. Links to other sites keep it.

## [1.6.2] - 2026-12-12

### Fixed

- **The blog could miss Magna SEO entirely when SEO's registry was built first.** The blog
  joined the registry only by listening for it to be built, and a container builds a singleton
  once: if anything resolved the registry before the blog booted, the blog never joined, and its
  posts and listings lost their structured data, sitemap and scan entries. It now joins an
  already-built registry directly.
- A published Magna Pages page at `/blog` takes over only the front listing: posts and every
  other listing keep their own head, and a test now pins that.

Note: posts and listings drawn by Magna Pages get the blog's head (BlogPosting, Blog,
BreadcrumbList) only with a Pages release that asks SEO by path (0.9.3-alpha and later). An
older Pages gives them its minimal page head whatever the blog version.

## [1.6.1] - 2026-12-12

Posts without a featured image, and post-body blocks a theme can style.

### Added

- **Generated covers.** A post with no featured image shows a gradient cover with its category
  name in the post header, the magazine lead carousel and sections, the card grid and the list,
  instead of nothing. It is worked out from the category and the slug, so posts in one category
  share a colour family and the same post looks the same on every request. It is pure markup: no
  file, no upload, no database change. Hook: `.featured--fallback` with `.featured__label`.
- **Class hooks on post-body blocks.** FAQ items render as `details.faq__item` with
  `summary.faq__question` and `div.faq__answer`; a call to action renders as `.cta`
  (`.cta--custom` when the author chose a background) with `h3.cta__title`, `div.cta__text` and
  `a.btn.cta__button`. The full list is in the post view's header and in the docs.
- **Baseline styles** for the generated cover, tag chips and the call-to-action box in the post
  stylesheet, so a site whose theme styles none of them still looks finished.

### Changed

- Post tags are links to their tag listings (`a.post-tags__tag`, `rel="tag"`) instead of plain text.
- The post's featured image carries the post title as its alt text and loads at high priority.

## [1.6.0] - 2026-12-12

A magazine front page for the blog, and a search-ready head for `/blog`.

### Added

- **Front page settings** (Blog settings → Front page): the `/blog` title, a description used
  under the title and as the meta description, and a **Layout** — List (as before) or Magazine.
- **Magazine layout.** Page 1 of `/blog` shows the five newest posts as lead stories (a carousel
  that works without JavaScript), a section for each of the six freshest categories with its four
  newest posts, then the rest of the page. Pages 2 onwards are a plain grid that starts where
  page 1 ended. The sections load in a fixed number of queries, however many categories there are.
- **BreadcrumbList** (with Magna SEO) on every listing and post: Home › Blog › category › post.
- The front listing's share image is the newest post's featured image.
- Listing items carry their category name and listing URL.

### Changed

- Listing images carry `width`/`height` (16:9), `decoding="async"` and the post title as `alt`.

## [1.5.0] - 2026-12-09

Blog posts get a real search and share head, and the blog gets its listings and a feed.
Release together with Magna SEO 1.3.0 and Magna Pages 0.9.3-alpha.

### Added

- **Listings.** `/blog`, `/blog/category/{slug}`, `/blog/tag/{slug}` and `/blog/author/{slug}`,
  drawn in the site shell by Magna Pages. Paginated with `?page=N` at the blog's posts-per-page
  setting; a page past the end is a 404. A category, tag or author with no post a visitor may
  see does not exist. An author's slug is their name, slugged.
- **RSS feed** at `/blog/feed.xml`: RSS 2.0, the latest 20 visible posts, each with its full body
  as `content:encoded`.
- **With Magna SEO 1.3:**
  - A post page's head is a full article head: `BlogPosting` with author, dates, category as
    `articleSection`, tags as `keywords` and series as `isPartOf`. Also `article:*` tags, and the
    featured image (with its dimensions) as `og:image`, `twitter:image` and an `ImageObject`.
  - The post's whole SEO override applies on the page: title, canonical, robots, Open Graph and
    Twitter. Before, only the description did.
  - Listings are `CollectionPage`s (`/blog` is also a `Blog`), self-canonical per page, with
    `rel="prev"`/`rel="next"`.
  - Every blog page links the feed with `<link rel="alternate">`.
  - The listings join `sitemap-blog.xml`, and the feed is listed in the Blog section of `llms.txt`.
  - Publishing a post pings IndexNow (when the site has opted in), by hand or through
    `blog:publish-scheduled`. So do editing a live post and unpublishing one.

### Changed

- With a Magna SEO older than 1.3, the blog no longer registers with SEO, and says so in the
  log. Its source implements SEO 1.3 contracts, which an older SEO cannot load.

## [1.4.0] - 2026-11-19

### Added

- **Demo posts leave with their theme's demo content.** With a plugin SDK that defines
  `RemovesSiteKitRows`, the `blog:posts` section can remove the posts a theme's demo
  brought, when the site still has them exactly as shipped. They are deleted outright, not
  trashed: a trashed post keeps its slug and would block both a re-import and the next
  theme's post of the same name. A featured image goes with its post unless another post
  uses it. Categories and tags stay. On an older SDK nothing changes.

## [1.3.1] - 2026-11-18

### Fixed

- **Magna SEO could not pair a post with its SEO settings.** Post subjects now carry the post's id.
  A focus keyword saved in the post editor showed after reload, but the SEO dashboard still
  counted every post as having none. SEO Content also offered no edit fields for posts, and
  scores were never stored. A post marked noindex now also leaves the sitemap and `llms.txt`.
  Release together with Magna SEO 1.2.2.
- **The pre-commit hook refused commits that only touched files phpstan excludes** ("No files
  found to analyse."). Excluded paths are now filtered out first.
- Two phpstan errors in the site-kit posts section, with no change in behaviour.

## [1.3.0] - 2026-10-22

### Added

- **Posts in site kits (`blog:posts`).** A theme's demo content — or a site kit promoted
  between environments — can now carry posts with their category, tags and featured image.
  Rows are keyed by slug; content is sanitized like the editor's; an inline featured image
  must decode as the image type it claims and stay under 5 MB (remote URLs, SVG and path
  traversal are dropped); categories and tags are created when missing and never renamed;
  the author is only ever the user applying the kit. `published_days_ago` keeps demo posts
  recent.

## [1.2.1] - 2026-10-21

### Fixed

- **The post editor's Publish date was blank, and saving moved the date.** The builder seeded the field
  with the record's serialised UTC timestamp, which a date-time input cannot show; saving then wrote that
  UTC time back as the site's local time, shifting the publish date by the site's UTC offset on every save
  (and with it any date-based permalink). The field now holds the date on the site's own clock.
- **Delivery API prev/next stay in the post's language.** A French post's `adjacent` links are French
  posts, as on the post page.

### Added

- `url` on every entry of a post's `translations` in the delivery API — where that translation is served,
  language prefix included.
- `GET /api/v1/blog/posts/{slug}/comments/stamp`: a signed `_ts` for API comment forms, the same bot check
  the post page's form carries.

### Deprecated

- The unsigned `form_started_at` comment field. Still honoured; removal planned for 2.0. Send `_ts` instead.

## [1.2.0] - 2026-10-21

Requires Magna 1.6.2 or later (its render context, page-cache, locale and form-token seams).

### Added

- **Paginated post listings.** The Blog posts block has a *Pagination* setting: newer / older pages of
  "How many" posts (or the *Posts per page* setting), page 1 at the bare path and `?page=N` after it, a
  404 past the last page, and core's `magna-pagination` navigation. The `blog.posts` and
  `blog.featured` data sources serve pages to the Pages Loop block too.
- **Language-prefixed post URLs.** A post in one of the site's non-default languages is served, and
  linked everywhere, under that language's prefix (`/fr/blog/bonjour`). Prev/next links stay within the
  language, and a post's translations are offered as hreflang alternates.
- **Cached post pages.** Guest post pages and post listings are stored by the Magna Pages cache and purged
  when a post (autosaves of published posts included), a visible comment, a category, a tag or a Blog
  setting changes. A post scheduled for later appears on time with no save, and a comment form closes on
  time.
- **Redirects for moved posts.** Changing a published post's slug, date, category or language, renaming
  a category, deleting one (its posts move to Uncategorised), or editing the permalink pattern redirects
  each old URL to the new one, through Magna Pages' redirects.
- **Comments on post pages.** Each post shows its approved comments, oldest first, with one level of
  replies, and a comment form while comments are open, held for moderation or auto-approved per
  settings. The form works on cached pages (core's form token), carries a signed render stamp and a
  honeypot, is rate limited, and can show a captcha when Magna Defence enables the new *Blog comment form*
  surface (off by default). "Require login to comment" means signed in to the Magna panel; a signed-in
  commenter's name and email come from their account.
- **Excerpts for every post.** A post without an excerpt is summarised by the first paragraph of its body
  (up to 160 characters, cut between words), used for listings, the page's meta description and SEO. The
  post builder gains an Excerpt field (up to 300 characters), required on save when *Allow empty excerpt*
  is off. Existing posts are backfilled on update.
- **Delivery API:** posts carry `summary` and `url`; adjacent posts carry `url`. Comment submissions may
  send the `_ts` render stamp, which is then verified. No field was renamed or removed.

### Changed

- The API and the post page's form share one comment submission path. A reply to a reply is filed under
  its top-level comment (one level deep was already all the API ever listed).

## [1.1.1] - 2026-10-20

Requires Magna 1.6.0 or later.

### Fixed

- **The post editor works on installed sites.** The editor's compiled bundle (`dist/blog-editor.js`)
  was gitignored, so every release — which Composer installs straight from the git tag — shipped
  without it. On an installed site the editor showed a title and no body, `filament:assets` aborted on
  the missing file, and no post could be written. The bundle is now committed, a test fails if it
  ever stops being tracked, and the plugin's pre-commit hook refuses an editor-source change that
  arrives without the rebuilt bundle.

## [1.1.0] - 2026-10-20

Requires Magna 1.6.0 or later.

### Added

- **Public post pages.** With Magna Pages installed, every published, public post is served at its
  permalink inside the site's layout (header, footer, theme), with its title and description in the
  page's meta. Drafts, scheduled, private and password-protected posts, unknown slugs and any
  non-canonical path for a multi-segment pattern get the site's 404. Without Pages the blog stays
  headless.
- Stable class hooks on the post page (`post-title`, `post-meta`, `featured`, `post-body`,
  `post-nav`) for themes to style.

### Changed

- The permalink pattern now drives the post page path, every post link (Loop source, related posts,
  previous/next), the sitemap and the builder's slug prefix. Each token must be a whole segment and
  `{slug}` is required; otherwise `/blog/{slug}` is used and a warning is logged. Changing the pattern
  does not redirect old URLs.
- Related posts in the delivery payload gain `url` and `image` beside the existing `slug` and
  `featured_image`.

### Fixed

- The table-of-contents block keeps its title and numbering settings.
- Related posts render as links.

### Security

- Slugs from JSON bundles and WordPress imports are normalised to `[a-z0-9-]`.
- Cover and link-card images can no longer inject CSS through a crafted URL.
- Links, buttons and embeds are re-validated at render time; `/\host` URLs are refused as
  protocol-relative; the raw HTML block drops `id`, `srcset` and `data:` images.

## [1.0.0] - 2026-08-17

Initial public release.

### Added

- Headless blog management for Magna CMS.
- Rich **Editor.js** block editor with 30+ content blocks, sanitised server-side and stored as
  structured JSON.
- **Categories** (nested), **tags** (flat) and **series** with ordered navigation.
- Posts with excerpts, featured images, primary author and co-authors, per-post locale and translation
  groups.
- Editorial workflow: draft, pending review, published, scheduled and archived states, plus soft-delete
  Trash.
- Scheduled publishing.
- Revisions with configurable pruning and restore.
- Media-library integration for featured images and editor uploads.
- Read-only **delivery API** for published, public posts, with filtering, search, pagination, related
  and adjacent posts, taxonomies, comments and reactions.
- Comments with honeypot and optional Akismet spam protection, held for moderation or auto-approved.
- Anonymous reactions with a non-reversible per-visitor fingerprint.
- CSV export (formula-injection safe) and WordPress (WXR) import.
- GDPR personal-data export and erase.
- Webhook events for post published, updated and deleted.
- Optional integration with the Magna SEO plugin for per-post metadata (search title, description,
  canonical URL, robots, Open Graph and Twitter), plus sitemap and scan coverage — enabled automatically
  when the SEO plugin is installed, and fully decoupled otherwise.
- Admin internationalisation via a `blog::` translation namespace.
- Security hardening: allowlist content sanitiser with an escaping renderer, SSRF-protected editor
  fetches (special-use IP-range blocking and connection pinning), CSV formula-injection protection,
  network-disabled XML import, and server-side per-record authorisation.

[1.0.0]: https://github.com/Magna-CMS/Blog/releases/tag/v1.0.0
