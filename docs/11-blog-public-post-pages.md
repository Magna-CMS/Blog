# Blog public post pages

With the **Magna Pages** plugin installed, every published, public post is served as a page of your site, inside your theme's layout. Without Pages this does nothing, and you deliver posts through the [Delivery API](/docs/blog-delivery-api) instead.

## Where posts live

Each post is served at the **Permalink pattern** set in **Magna Blog → Settings**. The default is `/blog/{slug}`. For the tokens and rules, see [Configuration](/docs/blog-configuration).

Every blog link uses the same pattern, and so does the sitemap when Magna SEO is installed. Only a post's canonical path answers.

The page uses the post's title and description as its meta information.

## What is not served

These all return the site's 404 page:

- drafts, posts pending review, scheduled posts, and archived posts;
- published posts whose publish date is still in the future;
- private and password-protected posts;
- unknown slugs.

A Pages page published at the same path takes precedence over the post.

## Listing posts: the Blog posts block

To build a blog index, such as a `/blog` page, add the **Blog posts** block to a page in the Pages builder. It has these fields:

| Field | Options |
|---|---|
| **Heading** | Optional heading text. |
| **Show** | **Latest posts** or **Featured posts**. |
| **How many** | The number of posts (default 6, at most 50). With pagination, this is the number per page. If it is empty, the **Posts per page** setting is used. |
| **Pagination** | **None**, or **Newer / older pages**. Page 1 is the bare path, and later pages use `?page=N`. A page past the end returns a 404. |

Two paginated Blog posts blocks on the same page follow the same `?page=` parameter, so they move together.

Posts are also available to the Pages **Loop** block as two data sources: **Blog — latest posts** and **Blog — featured posts**.

The plugin also adds a **Styled FAQ** block to the builder. It has these fields:

- **Questions**;
- a **Style**, with the same 20 templates as the editor's FAQ block;
- **First answer**: Closed or Open;
- **FAQ structured data**: Include or Leave out.

## The magazine front page

Set **Magna Blog → Settings → Front page → Layout** to **Magazine** and the first page of `/blog` becomes a front page:

- **Lead stories.** The five newest posts, as a carousel. Without JavaScript it is a row you can swipe or scroll. A small script adds previous and next buttons and a dot for each story. Nothing moves on its own.
- **Category sections.** The six categories with the most recently published posts, newest first. Each shows its four newest posts and links to its category listing.
- **More stories.** The rest of the page's posts.

The lead stories and **More stories** together are exactly the posts of page 1, so page 2 continues where page 1 ends and no post appears twice. Pagination, `rel="prev"` and `rel="next"`, and the posts named in the `Blog` structured data all stay the same as in the list layout.

The first lead image loads at high priority, because it is usually the largest thing on the screen. Every other image loads lazily. Every image carries `width` and `height` in the 16:9 ratio, so a theme that crops images to 16:9 never shifts the layout.

## Comments on the page

Each post page shows its approved comments, oldest first, with up to 100 top-level comments. While comments are open, the page also shows a comment form.

The form works on cached pages, carries a signed render stamp and a honeypot, is rate limited, and can show a captcha when a captcha plugin enables it. See [Comments and reactions](/docs/blog-comments-and-reactions).

## Languages

A post whose language is one of the site's additional languages is served under that language's URL prefix, for example `/fr/blog/bonjour`. Other posts are served at the bare path. Previous and next links stay within the post's language, and posts in the same **Translation group** are offered as alternates.

## Redirects

Some changes move a post's URL. When that happens, the old URL redirects to the new one through Magna Pages' redirects. These changes include:

- the slug, publish date, category or language of a published post;
- renaming a category's slug;
- deleting a category;
- editing the permalink pattern.

A permalink pattern change works out the redirects for every published post during the save. On a very large blog, that save can take a moment.

## Caching

Guest views of post pages and Blog posts listings are stored in the Pages cache. The cache is purged when one of these changes:

- a post, comment, category or tag;
- any Blog setting.

A post published for a future date appears on time without another save, and a comment form closes on time.

## Theming

Themes style the post page with CSS:

- The `<article>` sits directly inside `.magna-frontend-page--content`, with `.post-title`, `.post-meta` (`.who`, `.dot`), `.featured`, `.post-body` and `.post-nav`. A reading-time label uses `.reading-time`.
- A post with no featured image gets a generated cover instead: `div.featured.featured--fallback`, with its gradient as an inline style (the two colours are also set as `--fallback-from` and `--fallback-to`) and the category name in `.featured__label`. Listings use the same hook on their own image class, for example `span.archive-card__image.featured--fallback`.
- Tags are `ul.post-tags > li > a.post-tags__tag`, each linking to its tag listing.
- Blocks inside `.post-body` carry these hooks:
  - FAQ: `.faq[data-template]` holding `details.faq__item`, each with `summary.faq__question` and `div.faq__answer`;
  - Details: `details.magna-details` with `summary` and `.magna-details__body`;
  - Call to action: `.cta`, plus `.cta--custom` when the author picked a background, holding `h3.cta__title`, `div.cta__text` and `a.btn.cta__button`. The button's colours are inline, so a theme restyling it needs `!important`;
  - Others: `.callout.callout-{type}`, `.pullquote`, `.checklist`, `.gallery`, `.cover`, `.embed`, `.link-card` and `section.footnotes`.
- The comments section follows the article as `section.post-comments#comments`, with these classes:
  - `.post-comments__title` and `.post-comments__list`;
  - `li.post-comment#comment-{id}`, containing `.post-comment__meta`, `.post-comment__author`, `.post-comment__date`, `.post-comment__text`, `details.post-comment__reply` and `.post-comment__replies`, with `.post-comment--reply` on replies;
  - `.post-comments__notice` (`--pending`, `--approved`), `.post-comments__closed` and `.post-comments__login`;
  - `form.post-comments__form` with `.post-comments__submit`.
- The paginated Blog posts block renders core's `magna-pagination` navigation.

Themes style the listings with CSS too:

- The list layout wraps everything in `section.magna-blog-archive`. Its header holds `.archive-title` and `.archive-description`. Each post is an `article.archive-item` with `.archive-item__image`, `.archive-item__title`, `.archive-item__meta` and `.archive-item__summary`. The pager is `nav.archive-pagination` (`__prev`, `__current`, `__next`), and `.archive-feed` holds the RSS link.
- The magazine layout wraps everything in `.magna-blog-archive.magna-blog-archive--magazine`. Its parts are:
  - `.archive-header`, with `.archive-title` (and `.archive-title__page` past page 1) and `.archive-description`;
  - `section.archive-lead[data-blog-slider]`: `.archive-lead__viewport` contains `ol.archive-lead__track`, whose `li.archive-lead__slide` items each hold an `article.archive-lead__story` with `__media`, `__image`, `__body`, `__title` and `__summary`. The controls are `.archive-lead__controls` with `__prev`, `__next`, `__dots` and `__dot` (the current dot has `aria-current="true"`). The controls ship `hidden`, and the script reveals them and adds `.is-enhanced` to the carousel. Lay the track out as a horizontal scroll-snap row;
  - `section.archive-section` with `.archive-section__header`, `__title`, `__more` and `__description`;
  - `section.archive-latest` with `.archive-latest__title`;
  - `.archive-grid` of `article.archive-card`, with `__media`, `__image`, `__body`, `__title` and `__summary`;
  - `.archive-kicker`, the category link above a title, and `.archive-meta` with `__author` and `__dot`.

## Structured data with Magna SEO

Listings and posts carry a `BreadcrumbList`. A listing's trail is Home, then the blog front page, then the listing. A post's trail is Home, the blog front page, its category when it has one, then the post. The front page's share image is the newest post's featured image.
