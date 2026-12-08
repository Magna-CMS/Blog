# Blog comments and reactions

Readers can comment on posts and leave anonymous reactions. Comments arrive from two places, which follow the same rules:

- the comment form on public post pages (with Magna Pages);
- the delivery API.

## When a post accepts comments

A post accepts new comments only if all of the following are true:

- **Enable comments site-wide** is on in **Magna Blog → Settings**.
- **Allow comments on this post** is on in the post's **Discussion** section. It is on by default.
- The post was published less than **Close comments after (days)** days ago. With `0`, comments never close.

Comments are only shown for, and accepted on, public published posts.

## Moderation

**New comment handling** in Blog Settings decides what happens to a new comment:

- **Hold for moderation** (the default) stores it as Pending.
- **Auto-approve** publishes it at once.

Only approved comments are shown on post pages and returned by the API.

Moderate on the **Comments** screen under **Magna Blog** (permission `blog.comments.manage`):

- The submenu has **All Comments**, **Pending** (with a count badge) and **Spam**.
- Each row has **Approve** and **Mark as spam**, and the same actions are available in bulk.
- **Edit** changes the body or status. **Delete** removes the comment.
- You can filter by status or by post.

The comment statuses are Pending, Approved and Spam.

## Threads

Threads are one level deep. A reply is attached to an approved comment on the same post, and a reply to a reply is filed under the top-level comment. Comment text is stored as plain text, with markup stripped, and may be up to 5000 characters.

## Who can comment

- **Guests** give a name and an email.
- **Signed-in users.** On the post page's own form, a commenter signed in to the Magna panel comments under their panel account's name and email.
- **Require login to comment** restricts the post page's form to signed-in panel users. The site has no separate member accounts. Through the API, the flag is reported in the post payload (`comments.require_login`), and enforcing it is up to your frontend. The API never accepts an author ID from the client.

## Spam protection

Every submission passes these checks:

- **Honeypot.** A hidden field that people never fill in. Any value marks the submission as spam. The field name comes from `BLOG_COMMENT_HONEYPOT` (default `website`).
- **Signed render stamp** (`_ts`). The form carries a signed timestamp from when it was shown. A submission that arrives faster than `BLOG_COMMENT_MIN_SECONDS` (default 2 seconds) is treated as a bot. The post page's form always requires the stamp. On the API it is checked whenever the client sends one.
- **Akismet** (optional). Set `BLOG_COMMENT_SPAM_DRIVER=akismet` and `AKISMET_KEY` to add Akismet content scoring on top of the honeypot.
- **Captcha** (optional). If a captcha plugin such as Magna Defence is installed, it can enable a captcha on the **Blog comment form** surface. It is off by default.
- **Rate limits.** The post page's form accepts 10 submissions per minute. The API accepts 20 submissions per minute, and stamp requests are limited to 60 per minute.

A submission refused as spam is not stored. The post page's form answers it as if it had been accepted. The API answers with HTTP 422 and a generic message.

## Reactions

Visitors can react to a post anonymously. The default types are `like`, `love`, `clap` and `insightful`, set in `reactions.types` in the plugin's `config/blog.php`. An empty list turns reactions off.

- Reacting is a toggle. Sending the same type again from the same visitor removes the reaction.
- A visitor is identified by a keyed hash of their IP address and user agent. The raw IP is never stored.
- Reaction counts are included in the post payload of the delivery API.

Reactions are submitted through the delivery API. See [Delivery API](/docs/blog-delivery-api).

## Privacy

The plugin takes part in Magna's personal-data export and erasure. Erasing a user removes their link as a post author and anonymises their comments.
