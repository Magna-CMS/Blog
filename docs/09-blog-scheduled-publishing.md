# Blog scheduled publishing

You can prepare a post now and have it go live at a later date. The blog supports two ways of doing this, and they differ in whether they need the host's cron.

> **Note:** The **Scheduled** status depends on Laravel's task scheduler. Your host must run this cron entry every minute:
>
> ```
> * * * * * php artisan schedule:run
> ```
>
> Without it, posts with the Scheduled status stay unpublished indefinitely. Magna cannot add this cron entry for you, so set it up in your hosting control panel or crontab.

Scheduling needs the `blog.posts.publish` permission. A user without it cannot set the Scheduled, Published or Archived status.

## Option 1: the Scheduled status (needs cron)

1. In the post builder's **General** tab, set **Status** to **Scheduled**.
2. Set **Publish date** to when the post should go live. The field appears once the status is Scheduled or Published. The date is in the site's timezone.
3. Let the builder save. Autosave stores the status and date after you pause, and clicking **Preview** also saves.

Do **not** click **Save Draft** afterwards, because it sets the status back to Draft. Do not click **Publish post** either, because it sets the status to Published. That works too, but it is Option 2.

The plugin registers the command `blog:publish-scheduled` with Laravel's scheduler, to run every minute without overlapping runs. Each run finds posts whose status is Scheduled and whose publish date has passed, and changes their status to Published. Because the change is a normal save:

- the `blog.post.published` webhook fires at that moment;
- a revision is recorded;
- the blog's cached public pages are purged.

A Scheduled post with **no** publish date is never published by the command. Always set a date.

You can run the command by hand to check it:

```
php artisan blog:publish-scheduled
```

It prints either "No scheduled posts are due." or "Published N scheduled post(s).". Two runners started at once, for example on two servers, never publish the same post twice.

## Option 2: publish with a future date (no cron needed)

1. Set **Status** to **Published** so that **Publish date** appears.
2. Pick a future date.
3. Click **Publish post**.

The post is saved as Published, but every reader of the blog treats a post as live only once its publish date has passed:

- the delivery API;
- public post pages;
- the Blog posts block and data sources;
- the category and tag counts.

So the post appears at its date without any further action. With Magna Pages, cached listings are set to expire at that moment.

The difference from Option 1: the `blog.post.published` webhook fires when you click **Publish post**, not when the post goes live.

## What else uses the scheduler

`blog:flush-views` runs every five minutes. It saves view counts, which are buffered in the cache when posts are read through the delivery API. Without the cron, view counts are not saved.

## Related

- [Usage](/docs/blog-usage): statuses and the review workflow.
- [Revisions](/docs/blog-revisions).
