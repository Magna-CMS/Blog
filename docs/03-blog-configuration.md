# Blog configuration

Most blog options live on one admin page. A few infrastructure options come from environment variables.

## The Blog Settings page

Open **Magna Blog → Settings**. The page title is **Blog Settings**, and you need the `blog.settings.manage` permission to see it. Change what you need, then click **Save settings** at the top of the page.

Saving this page purges the blog's cached public pages. If you changed the permalink pattern, it also records a redirect from every published post's old URL to its new one.

### General

| Setting | Effect |
|---|---|
| **Posts per page** (1–100) | The default page size for the delivery API's post list. It also sets the page size of a paginated **Blog posts** block whose "How many" field is empty. |
| **Enable revisions** | When off, saves record no revisions. See [Revisions](/docs/blog-revisions). |
| **Max revisions** (1–200) | How many revisions are kept per post. Older ones are pruned on each new revision. |

### Front page

These shape the listing at `/blog`.

| Setting | Effect |
|---|---|
| **Title** | The listing's heading, page title and `Blog` name in structured data. The default is `Blog`. |
| **Description** | One or two sentences shown under the title, and used as the page's meta description. |
| **Layout** | **List** shows one post after another (the default). **Magazine** turns the first page into a front page: the five newest posts as lead stories in a carousel, a section for each of the six categories with the most recent posts (four posts each), then the rest of the page's posts. Later pages are a plain grid. Category, tag and author listings always use the list. See [Public post pages](/docs/blog-public-post-pages#the-magazine-front-page). |

### Permalinks

| Setting | Effect |
|---|---|
| **Permalink pattern** | Where each post's public page lives, and the URL that blog links and the sitemap use. The default is `/blog/{slug}`. The tokens are `{slug}`, `{year}`, `{month}`, `{day}` and `{category}`. Each token must fill a whole path segment, and `{slug}` is required. A pattern the site cannot serve falls back to `/blog/{slug}`. Changing the pattern redirects every published post's old URL to its new one (through the redirects of Magna Pages). |

Some examples: `/blog/{slug}`, `/blog/{year}/{slug}` and `/blog/{category}/{slug}`. A pattern like `/blog/{year}-{slug}` is not valid, because a token must be a whole segment.

### Editor

| Setting | Effect |
|---|---|
| **Autosave interval (seconds)** (2–120) | How long the post builder waits after you stop typing before it saves in the background. |

### Fonts

Use **Custom fonts** (the button is **Upload a font**) to add your own font files. Each needs a **Name** and a **Font file (woff2, woff, ttf, otf)** of up to 4 MB. Uploaded fonts appear in the editor's font pickers next to the built-in fonts.

### Content

| Setting | Effect |
|---|---|
| **Default category** | The category a post is filed under when none is chosen. If it is empty or no longer exists, the post goes under **Uncategorised**. |
| **Default language** | Pre-selected as the language of every new post. |
| **Allow empty excerpt** | When off, an excerpt is required when you click **Save Draft**, **Publish post** or **Submit for review**. Background autosaves are never blocked. |

### Custom Fields

| Setting | Effect |
|---|---|
| **Public meta keys** | Custom field keys that the delivery API may include in a post's `meta` object. Custom fields are private by default, so a key not listed here is never served. Keys may contain only letters, numbers and `_ . : -`. |

### Comments

| Setting | Effect |
|---|---|
| **Enable comments site-wide** | The master switch. When it is off, no post accepts comments. |
| **Require login to comment** | On the public post page, only signed-in users can comment. "Signed in" means a Magna panel user, because the site has no separate member accounts. The delivery API reports this flag so a headless frontend can enforce it. |
| **New comment handling** | **Hold for moderation** (the default) or **Auto-approve**. |
| **Close comments after (days)** | Closes a post's comments this many days after its publish date. `0` means never. |

### Settings the current version does not act on

The page also shows **Default status**, **Default author**, **Enable scheduling**, **Auto generate slug**, **Allow manual slug** and **Generate reading time**. The current version of the plugin saves these values but does not apply them:

- New posts always start as Draft.
- The post's author is always the user who creates it.
- Scheduled posts are published whether or not **Enable scheduling** is on.
- Slugs always follow the behaviour described in [Usage](/docs/blog-usage).
- Reading time is always calculated.

## Environment options

These are read from the environment through the plugin's `config/blog.php`:

| Variable | Default | Effect |
|---|---|---|
| `BLOG_COMMENT_SPAM_DRIVER` | `honeypot` | `honeypot`, or `akismet` to add Akismet scoring on top of the honeypot. |
| `AKISMET_KEY` | none | Your Akismet API key, used when the driver is `akismet`. |
| `AKISMET_SITE` | `APP_URL` | The site URL sent to Akismet. |
| `BLOG_COMMENT_MIN_SECONDS` | `2` | The minimum time between a comment form being shown and submitted. A faster submission is treated as a bot. |
| `BLOG_COMMENT_HONEYPOT` | `website` | The name of the hidden honeypot field. |
| `BLOG_DEFAULT_LOCALE` | `en` | The fallback language for new posts. The **Default language** setting overrides it. |

Two more options live only in `config/blog.php`:

- `reactions.types` lists the reaction types. The default is `like`, `love`, `clap` and `insightful`. An empty list turns reactions off.
- `editor.tools` lists the editor tools that are enabled, in toolbar order.

After changing environment variables on a site that caches its configuration, rebuild or clear the config cache so the new values take effect.

## Related

- [Comments and reactions](/docs/blog-comments-and-reactions)
- [Public post pages](/docs/blog-public-post-pages)
- [Delivery API](/docs/blog-delivery-api)
