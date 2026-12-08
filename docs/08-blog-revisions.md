# Blog revisions

Magna Blog keeps a history of each post. Every time a post is created or explicitly saved, the plugin writes a revision: a snapshot of the post, stored in Magna's shared revision store.

## What a revision contains

Each revision records these fields of the post at the moment it was saved:

- title, slug, excerpt
- the full block content
- featured image
- category and author
- status, visibility and publish date

Tags, co-authors, custom fields and the featured flag are not part of the snapshot.

## When a revision is written

- **On create and on explicit saves.** **Save Draft**, **Publish post** / **Update**, **Submit for review**, **Approve & publish** and **Send back** all write a revision.
- **Not on autosave.** The background autosave updates the post but does not add a revision. Long editing sessions therefore do not fill the history with intermediate states.
- **Not when nothing changed.** If the snapshot is identical to the latest revision, no new revision is written. For example, toggling only the featured flag does not add one.
- **Not when revisions are off.** If **Enable revisions** is turned off in **Magna Blog → Settings**, no revisions are written.

## How many are kept

**Max revisions** in Blog Settings (default 20, range 1–200) is the number of revisions kept per post. Each new revision prunes the oldest ones beyond that number.

When the scheduler publishes a **Scheduled** post, the status change is a normal save, so it is recorded as a new revision.

## Viewing and restoring

The current version of the plugin records revisions but has no screen in the post builder for browsing or restoring them. Revisions are kept in Magna's revision store under the entry type `blog_post`, keyed by the post's ID. A site operator can read them from there.

Magna core's management API endpoints for entry revisions (`/api/v1/manage/entries/{type}/{id}/revisions`) apply to core content types only. Blog posts are stored in the plugin's own tables, so those endpoints do not serve them.

## Related

- [Configuration](/docs/blog-configuration): the **Enable revisions** and **Max revisions** settings.
- [Usage](/docs/blog-usage): saving and autosave.
