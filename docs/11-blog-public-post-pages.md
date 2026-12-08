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
- The comments section follows the article as `section.post-comments#comments`, with these classes:
  - `.post-comments__title` and `.post-comments__list`;
  - `li.post-comment#comment-{id}`, containing `.post-comment__meta`, `.post-comment__author`, `.post-comment__date`, `.post-comment__text`, `details.post-comment__reply` and `.post-comment__replies`, with `.post-comment--reply` on replies;
  - `.post-comments__notice` (`--pending`, `--approved`), `.post-comments__closed` and `.post-comments__login`;
  - `form.post-comments__form` with `.post-comments__submit`.
- The paginated Blog posts block renders core's `magna-pagination` navigation.
