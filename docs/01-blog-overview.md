# Blog overview

Magna Blog (`magna-cms/blog`) adds a blog to Magna CMS. You write posts in the admin panel with a block editor, organise them with categories, tags and series, and publish them to your site, to a headless frontend through a JSON delivery API, or to both.

With the **Magna Pages** plugin installed, every published, public post is also served as a page of your site at its permalink, inside your theme's layout. Without Pages the blog stays headless: it handles writing, organising and delivering posts, and your own frontend handles presentation.

Current published version: see the plugin catalog in your admin panel.

## Requirements

- Magna core 1.x and PHP 8.3 or newer.
- The host's cron must run Laravel's scheduler every minute (`* * * * * php artisan schedule:run`). The blog relies on it to publish posts that have the **Scheduled** status and to save view counts. See [Scheduled publishing](/docs/blog-scheduled-publishing).
- Optional: **Magna Pages**, for public post pages and the **Blog posts** block.
- Optional: **Magna SEO**, for per-post search and social metadata in the post builder.

## Features

- **Full-screen post builder.** A block editor (Editor.js) beside a sidebar with **General**, **Block** and **SEO** tabs, with autosave and a preview link.
- **Editorial workflow.** The post statuses are Draft, Pending review, Scheduled, Published and Archived. Authors without publish rights submit posts for review, and editors approve them or send them back with a note.
- **Visibility.** Each post is Public, Private or Password protected. Only public, published posts are ever delivered.
- **Organisation.** Nested categories (with an "Uncategorised" fallback), tags, series with part numbers, co-authors, a language per post, translation groups and custom fields.
- **Revisions.** Explicit saves record a snapshot of the post, pruned to a configurable maximum.
- **Scheduled publishing.** Posts publish on their date without you having to save again.
- **Comments and reactions.** Comments can be held for moderation or approved automatically, with spam defences. Visitors can leave anonymous reactions.
- **Delivery API.** Read-only JSON endpoints for posts, categories, tags and comments, plus endpoints to submit comments and reactions.
- **Public post pages** (with Magna Pages). Configurable permalinks, automatic redirects when a URL changes, and cached pages that are purged on change.
- **Import and export.** CSV export from the Posts table, a JSON export/import bundle, and WordPress (WXR) import.
- **Webhooks.** The plugin emits the `blog.post.published`, `blog.post.updated` and `blog.post.deleted` events.
- **Privacy.** The plugin takes part in Magna's personal-data export and erasure for authors and commenters.

## Documentation

| Page | What it covers |
|---|---|
| [Installation](/docs/blog-installation) | Installing from the plugin catalog, and the permissions to grant |
| [Configuration](/docs/blog-configuration) | The Blog Settings page and the environment options |
| [Usage](/docs/blog-usage) | Writing, saving, reviewing, publishing and deleting posts |
| [Organising content](/docs/blog-organising-content) | Categories, tags, series, authors, languages and custom fields |
| [Block editor](/docs/blog-block-editor) | The editor and every block it offers |
| [Adding a block](/docs/blog-adding-a-block) | Developer checklist for adding a new editor block |
| [Revisions](/docs/blog-revisions) | What is recorded, when, and how pruning works |
| [Scheduled publishing](/docs/blog-scheduled-publishing) | Publishing a post at a future date, and the cron requirement |
| [Comments and reactions](/docs/blog-comments-and-reactions) | Moderation, spam protection and reactions |
| [Public post pages](/docs/blog-public-post-pages) | Post pages, permalinks and the Blog posts block (with Magna Pages) |
| [Delivery API](/docs/blog-delivery-api) | Headless endpoints, parameters and response shapes |
