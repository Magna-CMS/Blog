# Blog usage

This page covers everyday work with posts: writing, saving, reviewing, publishing and deleting them. For categories, tags and series, see [Organising content](/docs/blog-organising-content). For the blocks in the editor, see [Block editor](/docs/blog-block-editor).

## Finding your posts

In the navigation, **Magna Blog → Posts** opens a submenu:

- **All Posts** lists posts. If you do not hold `blog.posts.edit-others`, you see only your own.
- **Create post** opens the post builder.
- **Drafts** shows the list filtered to drafts, with a count badge.

The Posts table shows the title, category, status, visibility, author, a **Featured** toggle, the publish date and the time of the last update. A **Views** column is hidden by default.

You can filter the table by status, visibility, **Category**, **Featured** and trashed state. Select rows to **Export to CSV** or delete them in bulk.

Only users who can publish a post can switch its **Featured** toggle.

## The post builder

**Create post**, or editing a post, opens a full-screen builder:

- **Canvas.** Type the title in **Add title**, and the body below it. See [Block editor](/docs/blog-block-editor).
- **Top bar.** Holds **Preview**, a light/dark toggle, **Delete**, **Save Draft**, and **Publish post** or **Submit for review**.
- **Sidebar.** Has three tabs:
  - **General** holds the post settings.
  - **Block** holds the settings of the selected block.
  - **SEO** holds search and social fields when the Magna SEO plugin is installed. Without it, the tab tells you to install the plugin.

### General tab sections

| Section | Fields |
|---|---|
| **Summary** | **Status**, **Visibility**, **Password** (only for password-protected posts; leave it blank when editing to keep the current one), **Publish date** (shown when the status is Published or Scheduled), **Feature this post**, **Author** and **Co-authors**. |
| **Excerpt** | A short summary of up to 300 characters, shown in post lists and used as the search description. When it is empty, the first paragraph is used. |
| **Permalink** | The post's slug. |
| **Featured Image** | Upload an image (cropped to 16:9), or use **Browse media library**. |
| **Organisation** | **Category**, **Tags**, **Series**, **Part number**, **Language** and **Translation group**. |
| **Discussion** | **Allow comments on this post**. |
| **Custom Fields** | Key, type and value rows. See [Organising content](/docs/blog-organising-content). |

### Slugs

When you leave the title field, the slug is filled from the title. This happens if the slug is empty or still matches the previous title. You can type your own slug instead.

On save, the slug is made unique. If another post already uses it, a suffix is added.

## Saving

- **Autosave.** The builder saves in the background once you pause typing, after the **Autosave interval** set in Blog Settings. On a new post, autosave starts after you enter a title. The first save creates the post, and the address bar switches to the post's edit URL without reloading. Autosaves do not create revisions and do not send the `blog.post.updated` webhook.
- **Save Draft** saves the post and sets its status to Draft.
- **Preview** appears once the post has been saved. It saves your latest changes and opens the post in a new tab.

## Statuses and the review workflow

| Status | Meaning |
|---|---|
| Draft | Work in progress. Not delivered. |
| Pending review | Submitted by a contributor for an editor to check. Not delivered. |
| Scheduled | Will be published by the scheduler at its publish date. See [Scheduled publishing](/docs/blog-scheduled-publishing). |
| Published | Live once its publish date has passed. |
| Archived | Kept, but not delivered. |

The buttons you see depend on the `blog.posts.publish` permission:

- **Without publish rights**, you see **Submit for review**, which sets the post to Pending review. You can only set Draft or Pending review. A post that is already published keeps its status when you edit it, so your edit never unpublishes it.
- **With publish rights**, you see **Publish post**. On a published post the button reads **Update**. On a post pending review it reads **Approve & publish**, and a **Send back** button asks for an optional reason and returns the post to Draft.
- **The author sees the reason** under **Changes requested** in the Summary section. The note is cleared when the post is resubmitted or published.

If a post has no publish date when it is published, the current time is used.

## Visibility

| Visibility | Who can read it |
|---|---|
| Public | Delivered by the API and served as a public page once published. |
| Private | Never delivered by the API or served as a public page. |
| Password protected | Requires a password to be set. Never delivered by the API or served as a public page. |

## Deleting posts

**Delete** in the builder asks "Move this post to trash?" and soft-deletes the post. The table's delete actions need the same permission. A trashed post keeps its status, and you can list trashed posts with the table's trashed filter.

## Import and export

The plugin provides these Artisan commands for site operators with shell access:

| Command | What it does |
|---|---|
| `php artisan blog:export [--out=<file>]` | Exports all blog content (posts, taxonomies, meta) to a JSON bundle. The default file is `storage/app/blog-export.json`. |
| `php artisan blog:import <file>` | Imports a JSON bundle from `blog:export`. Posts are matched by slug, so running it twice is safe. |
| `php artisan blog:import-wxr <file>` | Imports posts, categories and tags from a WordPress WXR (`.xml`) export. |
| `php artisan blog:reindex` | Rebuilds the search index text for all posts. |

To export only some posts, use **Export to CSV** on the Posts table. It needs no shell access.

## Webhooks

The plugin registers three webhook events with Magna's webhook system:

| Event | When | Payload |
|---|---|---|
| `blog.post.published` | A post is created as Published, or changes to Published | `post_id`, `slug`, `status`, `title` |
| `blog.post.updated` | A post is saved (not on autosave) | `post_id`, `slug`, `status`, `title` |
| `blog.post.deleted` | A post is moved to the Trash | `post_id`, `slug` |
