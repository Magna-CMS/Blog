# Blog delivery API

The blog's delivery API is a read-only JSON API that headless frontends, static-site builds and apps use to fetch posts. It also has two write endpoints, for submitting comments and reactions.

The read endpoints only ever return **published, public** posts whose publish date has passed. Drafts, posts pending review, scheduled, archived, private and password-protected posts are never returned.

## Base URL and authentication

Magna mounts the plugin's API routes under the core API prefix. The base URL is:

```
https://your-site.example/api/v1/blog
```

Every endpoint requires a Magna API key, sent as a bearer token:

```
Authorization: Bearer mag_del_…
```

Create a key in the admin panel under **API → API Keys** with **Generate new key**, and choose the **Delivery** scope. Delivery keys start with `mag_del_`. Because the read endpoints return only public content, a delivery key is safe to embed in a frontend or a build. A management key (`mag_mgt_`) also works, but do not ship one to a browser.

Requests are rate limited per key. You set the limit when generating the key (**Rate limit (req / min)**). These responses come from the core API middleware:

| Status | Cause |
|---|---|
| 401 | The key is missing, invalid or expired, or its user account is suspended. |
| 429 | The key's rate limit is exceeded. |

## Endpoints

| Method | Path | Returns |
|---|---|---|
| GET | `/api/v1/blog/posts` | Paginated, filterable, searchable list of posts |
| GET | `/api/v1/blog/posts/{slug}` | One post with full content |
| GET | `/api/v1/blog/categories` | The category tree with post counts |
| GET | `/api/v1/blog/tags` | Tags that have posts, with counts |
| GET | `/api/v1/blog/posts/{slug}/comments` | Approved comments |
| GET | `/api/v1/blog/posts/{slug}/comments/stamp` | A signed `_ts` stamp for a comment form |
| POST | `/api/v1/blog/posts/{slug}/comments` | Submit a comment |
| POST | `/api/v1/blog/posts/{slug}/reactions` | Toggle a reaction |

An unknown slug, or a post that is not live and public, returns 404.

## Caching

The post, category and tag endpoints send a strong `ETag` and `Cache-Control: public`, with a `max-age` of 60 seconds for posts and 300 seconds for categories and tags. Send the ETag back in `If-None-Match` to receive `304 Not Modified` when nothing has changed.

## List posts

`GET /api/v1/blog/posts`

| Parameter | Type | Effect |
|---|---|---|
| `search` | string, up to 120 characters | Matches the title, excerpt and body text. Every word must match. |
| `category` | category slug | Posts in that category. Posts in its child categories are not included. |
| `tag` | tag slug | Posts with that tag. |
| `series` | series slug | Posts in that series. |
| `locale` | language code | Posts in that language. |
| `author` | user ID | Posts by that primary author. |
| `featured` | `1` / `0` | With `1`, only featured posts. |
| `year` | 1970–2100 | Posts published in that year. Required when `month` is sent. |
| `month` | 1–12 | Narrows `year` to a month. |
| `sort` | see below | Defaults to `-published_at`, newest first. |
| `per_page` | 1–100 | Defaults to the **Posts per page** setting. |
| `page` | integer | The page number. |

The sort values are `-published_at`, `published_at`, `title`, `-title`, `-views` and `views`. Invalid parameters are rejected with HTTP 422, and unknown parameters are ignored.

The response is a list of post summaries with pagination metadata:

```json
{
  "data": [
    {
      "id": 12,
      "title": "Hello world",
      "slug": "hello-world",
      "locale": "en",
      "excerpt": "A short summary.",
      "summary": "A short summary.",
      "url": "/blog/hello-world",
      "featured_image": "https://your-site.example/storage/blog-featured/hello.jpg",
      "author": "Jane Doe",
      "category": { "name": "News", "slug": "news" },
      "published_at": "2026-01-15T09:00:00+00:00",
      "reading_time": 3,
      "featured": false,
      "views": 120
    }
  ],
  "meta": { "current_page": 1, "last_page": 4, "per_page": 15, "total": 52 }
}
```

The summary fields are:

- `excerpt`: the excerpt as written, possibly `null`.
- `summary`: the excerpt, or text generated from the body when there is no excerpt.
- `url`: the post's public path under the permalink pattern, with the language prefix where one applies.

## Get one post

`GET /api/v1/blog/posts/{slug}`

This endpoint returns every summary field plus the fields below:

| Field | Content |
|---|---|
| `content` | The Editor.js document (`{"blocks": [...]}`), with dynamic blocks already filled in. These are the table of contents, related posts, post excerpt and featured image. See [Block editor](/docs/blog-block-editor). |
| `tags` | A list of `{name, slug}`. |
| `co_authors` | A list of names. |
| `comments` | `{enabled, require_login}`. `enabled` says whether the post accepts comments now. |
| `adjacent` | `{prev, next}`. Each is `{title, slug, url}` or `null`, and stays within the post's language. |
| `meta` | Custom fields whose keys are listed in **Public meta keys** or declared public by a plugin. |
| `reactions` | A count for each configured reaction type. |
| `series` | `{title, slug, position, total, prev, next}`, or `null` when the post is not in a series. |
| `translations` | A list of `{locale, slug, url}` for the other published posts in the same translation group. |
| `updated_at` | An ISO 8601 timestamp. |

Each request to this endpoint counts as a view, at most once per IP address per day. View counts are buffered and saved every five minutes by the scheduler.

Fields are only ever added to these payloads. Existing fields are not renamed or removed. Internal values such as the password hash and the trash state are never exposed.

## Categories and tags

`GET /api/v1/blog/categories` returns the whole category tree, sorted by name:

```json
{
  "data": [
    {
      "name": "News",
      "slug": "news",
      "description": null,
      "post_count": 5,
      "children": [
        { "name": "Releases", "slug": "releases", "description": null, "post_count": 2, "children": [] }
      ]
    }
  ]
}
```

`post_count` counts only live, public posts in that category. A parent's count does not include its children's posts.

`GET /api/v1/blog/tags` returns `{name, slug, post_count}` for each tag that has at least one live, public post.

## Comments

`GET /api/v1/blog/posts/{slug}/comments` returns approved comments. Top-level comments come newest first, and each carries its approved `replies`, oldest first:

```json
{
  "data": [
    {
      "id": 7,
      "author": "Sam",
      "body": "Great post.",
      "created_at": "2026-01-16T10:00:00+00:00",
      "replies": [ { "id": 8, "author": "Jane Doe", "body": "Thanks!", "created_at": "2026-01-16T11:00:00+00:00" } ]
    }
  ]
}
```

To submit a comment, follow these steps:

1. When your comment form is shown, call `GET /api/v1/blog/posts/{slug}/comments/stamp`. It returns `{"_ts": "…"}` and must not be cached. It is limited to 60 requests per minute.
2. Send `POST /api/v1/blog/posts/{slug}/comments` (limited to 20 per minute) with these fields:

| Field | Rules |
|---|---|
| `body` | Required. Up to 5000 characters. Markup is stripped. |
| `author_name` | Required. Up to 120 characters. |
| `author_email` | Required. A valid email address, up to 190 characters. |
| `parent_id` | Optional. The ID of an approved comment on the same post, for a reply. |
| `_ts` | Optional, but recommended. The stamp from step 1. A stamp younger than the minimum submit time (default 2 seconds) is treated as a bot. |
| `website` | The honeypot. Leave it empty. Its name follows `BLOG_COMMENT_HONEYPOT`. |
| `form_started_at` | **Deprecated.** An unsigned Unix timestamp, still honoured. Use `_ts` instead. |

A successful submission returns `201`:

```json
{ "data": { "id": 9, "status": "pending", "awaiting_moderation": true } }
```

The submission is rejected with `422` in these cases:

- comments are closed (`"Comments are closed for this post."`);
- a field is invalid;
- the submission is judged to be spam (a generic `"Your comment could not be submitted."`).

The API never accepts an author user ID from the client. If **Require login to comment** is on, your frontend must enforce it using the `comments.require_login` flag.

## Reactions

`POST /api/v1/blog/posts/{slug}/reactions` with `type` set to one of the configured types toggles that reaction for the visitor. This endpoint is limited to 60 requests per minute.

```json
{ "data": { "type": "like", "count": 4, "reacted": true } }
```

The endpoint returns `404` when reactions are disabled, and `422` for a type that is not configured.

## Related

- [Comments and reactions](/docs/blog-comments-and-reactions)
- [Configuration](/docs/blog-configuration)
