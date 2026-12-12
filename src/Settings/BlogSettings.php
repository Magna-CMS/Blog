<?php

declare(strict_types=1);

namespace MagnaCms\Blog\Settings;

use Magna\Settings\Settings;

/**
 * Backend/content settings for the Blog plugin. Frontend concerns (SEO, themes)
 * are deliberately excluded; the one routing value is the permalink pattern,
 * which PostPermalink reads for both post links and the public post page.
 */
class BlogSettings extends Settings
{
    // General
    public string $default_status = 'draft';

    public ?string $default_author_id = null;

    public int $posts_per_page = 15;

    /** Default language for new posts; pre-selected in the builder's language picker. */
    public string $default_locale = 'en';

    public bool $enable_scheduling = true;

    public bool $enable_revisions = true;

    public int $max_revisions = 20;

    // Slugs
    public bool $auto_generate_slug = true;

    public bool $allow_manual_slug = true;

    // Permalinks — read only through PostPermalink (links + the post page path).
    public string $permalink_pattern = '/blog/{slug}';

    // Front listing (/blog) — its heading, its meta description, and its shape.
    public string $front_title = 'Blog';

    public ?string $front_description = null;

    /** 'list' (one column of posts) or 'magazine' (lead stories, category sections, latest grid). */
    public string $front_layout = 'list';

    // Editor
    public int $autosave_interval = 5;

    /**
     * User-uploaded fonts available in the editor's font pickers. Each entry:
     * ['key' => string, 'label' => string, 'url' => string, 'format' => string].
     *
     * @var array<int, array<string, string>>
     */
    public array $custom_fonts = [];

    /**
     * Meta keys exposed through the delivery API. Custom fields are private by
     * default; only keys listed here (unioned with registry-declared public keys)
     * are ever serialised to the public post payload.
     *
     * @var list<string>
     */
    public array $public_meta = [];

    // Content
    public ?int $default_category_id = null;

    public bool $allow_empty_excerpt = true;

    public bool $generate_reading_time = true;

    // Comments — backend flags only; the comment submission UI is a frontend concern.
    public bool $enable_comments = true;

    public bool $require_login_to_comment = false;

    /** How new comments are handled: 'pending' (hold for moderation) or 'auto' (auto-approve). */
    public string $comment_moderation = 'pending';

    /** Auto-close comments this many days after publish. 0 = never close. */
    public int $comments_close_after_days = 0;
}
