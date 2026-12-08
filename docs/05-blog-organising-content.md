# Blog: organising content

Posts are organised with categories, tags and series. They also carry authorship, language and custom-field information. All of these are set in the **Organisation**, **Summary** and **Custom Fields** sections of the post builder's **General** tab. Categories, tags and series also have their own screens under **Magna Blog**.

## Categories

Categories are nested. Each post has one category.

On the **Categories** screen (permission `blog.categories.manage`), each category has these fields:

- **Name**.
- **Slug**, filled from the name. You can edit it.
- **Category image (optional)**.
- **Parent category**. Leave it at "top level" for a root category.
- **Description**, up to 1000 characters.

A category cannot be made its own parent or nested under one of its own descendants.

**Uncategorised.** A post saved without a category is filed under the **Default category** from Blog Settings. If none is set, it goes under an **Uncategorised** category (slug `uncategorised`). The plugin creates that category when it is needed, and it cannot be deleted.

**Deleting a category** moves its posts to **Uncategorised**. If your permalink pattern uses `{category}`, the affected posts' URLs change, and the old URLs are redirected. Renaming a category's slug redirects in the same way.

In the post builder, the **Category** field can create a new category inline, if you hold `blog.categories.manage`.

## Tags

Tags are flat, and a post can have any number of them. On the **Tags** screen (permission `blog.tags.manage`), each tag has a **Name** and a **Slug**. The **Tags** field in the builder can create a tag inline, if you hold `blog.tags.manage`.

## Series

A series groups related posts into an ordered set, such as a tutorial in parts.

On the **Series** screen (permission `blog.series.manage`), each series has a **Title**, a **Slug** and a **Description**.

In the builder, pick a **Series** and set the **Part number** to place the post in it. The delivery API then returns the series title, the post's position, the total number of parts, and links to the previous and next parts. See [Delivery API](/docs/blog-delivery-api).

## Authors and co-authors

The user who creates a post is its author, and the builder shows that user under **Author**. Use **Co-authors** to add extra bylines from your panel users. The primary author is never added again as a co-author.

Who can edit, publish or delete a post depends on authorship. See the permission table in [Installation](/docs/blog-installation).

## Featured posts

Users with publish rights can turn on **Feature this post** in the builder, or the **Featured** toggle in the Posts table. Featured posts can be requested on their own from the delivery API (`featured=1`). Magna Pages can also show them through the **Blog posts** block (Show: Featured posts) or the **Blog — featured posts** data source.

## Languages and translations

- **Language** sets the language of the post. New posts start with the **Default language** from Blog Settings.
- **Translation group** links posts that are translations of each other. Give them all the same key, up to 40 characters.

The delivery API lists a post's published translations, and filters posts by `locale`. With Magna Pages, a post in one of the site's additional languages is served under that language's URL prefix (for example `/fr/blog/bonjour`), and its translations are offered as alternates. See [Public post pages](/docs/blog-public-post-pages).

## Custom fields

The **Custom Fields** section of the builder stores extra values on a post. Click **Add custom field** and fill in these fields:

- **Key**: letters, numbers and `_ . : -` only.
- **Type**: Text, Number, True / false, JSON or Date.
- **Value**: for the JSON type, enter valid JSON.

Removing a row deletes that key from the post when you save.

Custom fields are **private by default**. The delivery API includes a key in a post's `meta` object only when the key appears in **Public meta keys** in Blog Settings. Other plugins can also declare a key as public through the plugin's meta registry (`MagnaCms\Blog\Support\MetaRegistry::define()`).
