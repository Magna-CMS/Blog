# Blog installation

You install Magna Blog from the admin panel. You do not need a terminal, Composer or a build step.

## Install from the plugin catalog

1. Sign in to the Magna admin panel as a user who can manage plugins.
2. Open **Plugins** (in the **System** group of the navigation).
3. Select the **Add New Plugin** tab. It lists the official plugin catalog.
4. Find **Blog** and click **Install**. The install runs in the background. If the background run cannot start, it runs in your request instead.
5. When the install finishes, open the **Installed Plugins** tab. If Blog is not enabled yet, click **Enable**.

Once the plugin is enabled, a **Magna Blog** group appears in the navigation, with **Posts**, **Categories**, **Tags**, **Series**, **Comments** and **Settings**. Each item is shown only to users who hold the matching permission (see below).

Updates come through the same page. When a newer version is published, the Plugins page offers an update for it.

To turn the blog off without removing anything, click **Disable** on the **Installed Plugins** tab.

## After installing

- **Cron.** Make sure your host runs `* * * * * php artisan schedule:run`. Without it, posts with the **Scheduled** status are never published and view counts are never saved. See [Scheduled publishing](/docs/blog-scheduled-publishing).
- **Public pages.** To serve posts as pages of your site, install **Magna Pages** as well. See [Public post pages](/docs/blog-public-post-pages).
- **Settings.** Review **Magna Blog → Settings**. See [Configuration](/docs/blog-configuration).

## Permissions

The plugin declares the permissions below. You grant them to roles in the admin panel under **Access → Roles**. Magna uses its own role system.

Actions on a single post combine permission with ownership. A user holding the permission can act on posts they wrote, and `blog.posts.edit-others` extends that to every post.

| Permission | What it allows |
|---|---|
| `blog.posts.view` | See the Posts screen and open the post preview. Without `blog.posts.edit-others`, the list shows only the user's own posts. |
| `blog.posts.create` | Create new posts. |
| `blog.posts.edit` | Edit posts (own posts, or any post with `edit-others`). |
| `blog.posts.edit-others` | Lifts the ownership restriction for editing, deleting, restoring, publishing and previewing, and lists everyone's posts. |
| `blog.posts.delete` | Move posts to the Trash. |
| `blog.posts.publish` | Publish, schedule and archive posts. Also covers featuring a post, and approving or sending back a post that is pending review. Users without it can only save drafts and submit posts for review. |
| `blog.posts.restore` | The restore ability on trashed posts (own posts, or any post with `edit-others`). |
| `blog.categories.manage` | The Categories screen, and creating a category from the post builder. |
| `blog.tags.manage` | The Tags screen, and creating a tag from the post builder. |
| `blog.series.manage` | The Series screen, and creating a series from the post builder. |
| `blog.comments.manage` | The Comments screen: approve, mark as spam, edit and delete comments. |
| `blog.settings.manage` | The Blog Settings page. |

A typical setup:

- **Contributor:** `view`, `create`, `edit`. This user writes posts and submits them for review.
- **Author:** adds `publish` and `delete`. This user publishes their own posts.
- **Editor:** adds `edit-others`, `restore` and the taxonomy and comment permissions. This user manages everyone's posts.

## Data the plugin stores

The plugin keeps its content in its own tables: `blog_posts`, `blog_categories`, `blog_tags`, `blog_post_tag`, `blog_post_author`, `blog_post_meta`, `blog_series`, `blog_comments` and `blog_reactions`. Post revisions go in Magna's shared revision store. If you uninstall the plugin and purge its data, these plugin tables are dropped, so export first if you want a copy (see "Import and export" in [Usage](/docs/blog-usage)).
