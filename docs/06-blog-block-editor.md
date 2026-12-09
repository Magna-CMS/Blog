# Blog block editor

The post body is written in an **Editor.js** block editor. Each paragraph, heading, image or embed is a separate block. The post is stored as a structured JSON document rather than as HTML, and the delivery API returns that document for your frontend to render.

## Working with blocks

- Click **+** beside an empty line, or use the editor's toolbox, to insert a block.
- Select text to open the inline toolbar.
- Drag blocks to reorder them. Undo is supported.
- With a block selected, the sidebar's **Block** tab shows its settings. These include:
  - the paragraph **Template** gallery;
  - an image's alt text;
  - button options;
  - the universal **Style** controls, such as alignment, text colour, background, accent colour, font size and font.

Fonts uploaded under **Custom fonts** in Blog Settings appear in the font pickers.

## Content blocks

| Block | Notes |
|---|---|
| **Text** (paragraph) | Inline formatting, plus a gallery of 36 paragraph templates in the **Block** tab, for example lead, drop cap, callout, card or terminal. |
| Heading | Levels 2, 3 and 4. |
| List | Ordered or unordered, nestable. |
| Checklist | Items that can be ticked. |
| Quote | Quote with caption. |
| Table | Rows and columns, with striped, bordered and compact options. |
| **Code** | Code with a language: bash, css, html, js, ts, json, php, python, sql, yaml, go, rust or java. |
| **Preformatted** | Plain preformatted text. |
| **Verse** | Text with line breaks preserved. |
| **Pullquote** | A highlighted quote. |
| **Callout** | A highlighted note. |
| Warning | A title and message. |
| **Details** | A collapsible section. |
| **FAQ** | Questions and answers, with 20 visual templates. |
| **Footnotes** | Footnote list. |
| **Delimiter** | A divider (dots, line, dashed or asterisks). |
| **Spacer** | Vertical space, optionally with a divider. |
| **Read more** | Marks the "read more" break. |
| **Page break** | Marks a page break. |

## Media blocks

| Block | Notes |
|---|---|
| **Image** | Pick an image from the Magna media library. You can add a caption, alt text, alignment, width and rounded corners. |
| **Gallery** | Several images. |
| **Cover** | An image with text over it. |
| **Video** | A video by URL. |
| **Audio** | An audio file by URL. |
| Embed | Paste a link from an allowed service: YouTube, Vimeo, Instagram, X/Twitter, Facebook, CodePen, Spotify, SoundCloud, TikTok, Twitch, Pinterest or Coub. Links from other hosts are dropped on save. |
| **Map** | A map for a place or address. |
| Attachment | Upload a file (up to 10 MB) and attach it to the post. |
| **Link** | A link card. The editor fetches the page's title and description on the server. |
| **RSS feed** | Items from an RSS feed, fetched on the server. |

## Layout and interactive blocks

| Block | Notes |
|---|---|
| **Buttons** | One or more buttons. Each has a link URL, type, colours, size, font, corner radius, full width, open-in-new-tab and `rel="nofollow"` options. |
| **Call to action** | A call-to-action panel. |
| **Social icons** | Links for X, Facebook, Instagram, LinkedIn, YouTube, GitHub, TikTok, Mastodon, email, RSS or a website. |
| Columns | Side-by-side columns. Each column can hold headings, lists, checklists, quotes, images, callouts, buttons and delimiters. |
| **Group** | A nested block group with the same child blocks as Columns. |
| Raw HTML | Custom HTML, cleaned by a server-side HTML sanitiser on save. Markup the sanitiser does not allow is removed. |

## Dynamic blocks

These blocks hold no content of their own. Their content is filled in when the post is delivered:

| Block | Filled with |
|---|---|
| **Table of contents** | The post's headings. |
| **Related posts** | Up to 12 other public, published posts that share this post's category (or, if set to match by tag, its tags). |
| **Post excerpt** | The post's excerpt. |
| **Featured image** | The post's featured image URL. |

Posts written with an older version may contain a "Media & text" block. Those blocks still save and render, but the block can no longer be inserted.

## How content is protected

Every block is checked on the server before it is saved:

- Unknown block types are dropped.
- Text is cleaned, and URLs, colours and option values are checked against allowlists.
- Empty blocks that need a URL or items are removed.
- When content is rendered, every value is escaped again.
- Link previews and RSS fetches made by the editor go through a hardened HTTP fetcher that refuses private and special-use network addresses.

The editor itself is a convenience, and the server never relies on it for safety.

## For developers

- Other plugins can add an editor tool without changing this plugin. Call `window.magnaBlog.registerTool('myBlock', { class: MyBlockTool, inlineToolbar: true })` before an editor mounts.
- A block is only kept on save if the server accepts it. See [Adding a block](/docs/blog-adding-a-block) for the full checklist.
- The enabled tool list is the `editor.tools` array in the plugin's `config/blog.php`.
