# Proof theme maintenance

This document records site-specific behavior for maintainers of Proof. It describes theme code and WordPress-facing settings, not server access, production deployment, backups, or recovery procedures.

Proof is designed for [JimLunsford.com](https://jimlunsford.com/). The latest source code and actual saved WordPress settings are authoritative when defaults or published content change.

## Homepage and Customizer

The homepage is an identity and discovery page. Start Here links direct readers into the site's major areas. Published Books appears after Start Here and before Latest Work. Open to Work follows Latest Work, then optional imagery and Follow.

The opportunities copy and links live in `template-parts/home/opportunities.php`. Employment is the primary message, followed by selected project work, speaking, training, and recovery or rebuilding conversations. Follow defaults to that heading and an empty Contact URL, avoiding a repeated contact link beside the opportunities section. Existing social setting identities and saved overrides remain intact; no database settings are migrated or deleted.

The book destination in Start Here uses the existing `proof_identity_destination_book_*` theme-mod keys. Its catalog description is deliberately independent of book count, titles, and available formats. A saved description continues to override the default.

Four homepage book features are maintained under **Appearance > Customize > Homepage: Published Books**. Each has independently editable `title`, `description`, `url`, and `image_id` fields. Customizer labels are numbered by display position. The keys remain persistent identities, not positions:

| Display position | Default book | Setting prefix | Default cover ID |
| --- | --- | --- | --- |
| 1 | The PERIOD Code | `proof_identity_published_books_one_` | 2586 |
| 2 | How to Rebuild Yourself | `proof_identity_published_books_three_` | 2690 |
| 3 | The Discipline Loop | `proof_identity_published_books_four_` | 2698 |
| 4 | The Disciplined Operator | `proof_identity_published_books_two_` | 2615 |

Version 2.0.17 inserts new `three` and `four` entries between legacy `one` and `two`. Both the frontend and Customizer follow the ordered defaults. No settings are migrated, renamed, repurposed, or written during an upgrade. Saved values, including intentionally blank fields, retain precedence.

A book feature is hidden if its title, destination URL, or valid cover image is missing. The remaining entries close the gap. Its link goes to the book's own page rather than directly to a purchase checkout. The full descriptions and purchase links belong on those pages. View All Books still points to `/books/`.

The cover IDs are JimLunsford.com defaults, not portable assets or required IDs for another installation. Before a separately authorized installation, verify the four attachments still exist and inspect saved overrides. Reverting to 2.0.16 restores its two-entry rendering; any new `three` and `four` values remain stored and unused until the newer theme is active again. Preserve theme mods and retain the previous theme package for rollback.

## Automatic Latest Work

`proof_get_identity_latest_work_query()` selects up to five published WordPress posts, ordered by original publication date, newest first. Every category, including Projects and featured posts, is eligible. Sticky status and later edits do not override that publication ordering.

Drafts, pending posts, scheduled posts not yet published, private posts, pages, custom post types, and trashed posts do not enter Latest Work. The section is omitted when no eligible posts exist. Queries restore WordPress post data after rendering.

Latest Work is distinct from Recent Work, curated featured posts, and category archives. The old manually curated Selected Work controls are no longer registered or read. Existing `proof_identity_latest_work_*` values remain stored but are not migrated or removed by theme updates.

## Law Enforcement & Corrections

The archive is the normal WordPress category at `/category/law-enforcement-corrections/`. The editable category description supplies its introduction. The published post with slug `why-i-loved-the-work` serves as its initial Start Here destination and featured story.

When that story is the category's only published article, it stays in the main WordPress category query to preserve indexability and canonical metadata. The page renders it once under Featured Stories and does not display an empty Recent Stories section.

When more articles are published, the featured story is excluded from the ordinary recent feed and normal 12-post pagination resumes. An unpublished featured story is not displayed as a published recommendation.

This is an intentional interaction with WordPress's main query and The SEO Framework; do not replace it with a separate query without equivalent route and metadata tests.

## Projects

The custom `/projects/` listing displays six published articles per page, separate from its curated project cards. Its special paginated canonical, Open Graph, schema, and 404 behavior lives in `inc/projects-pagination-seo.php`. The Redirection plugin owns the page-one legacy alias from `/category/projects/`; deeper legacy offsets are handled by the theme.

**Established archive presentation standard:** Recovery Standards and Discipline Dispatch are the visible reference for paginated archive layouts. The public H1 remains the plain archive name on every valid page. Page numbers belong in the browser's document title, not the visible H1; do not add a redundant "overview" link to continuation pages. On page one, retain the full approved introduction and any curated or featured cards. On later pages, omit repeated introductory and curated sections and begin the article listing beneath its normal section heading. For Projects, page one retains all four curated project cards; pages 2 and later retain the "Projects" H1 and "Project Notes" listing without the overview link. Preserve native pagination, post order, canonicals, Open Graph URLs, WebPage schema, ReadAction targets, category redirects, and out-of-range 404 responses. Any deliberate change to this convention requires founder approval and browser evidence comparing the established category archives.

**Current taxonomy boundary:** The Projects listing can include descendant category posts, but its page-count and invalid-page checks use the parent category's direct published count. The site's current category structure is flat. Introducing child categories requires a separate correction and tests for the shared eligibility/count rule.

## Résumé

The résumé is rendered by `page-resume.php`. Its headline, summary, availability line, capabilities, selected projects, experience, technical experience, and training come from the `proof_get_resume_*()` helpers in `inc/helpers.php`. Maintain those sections in the theme source. WordPress page-editor content, when present, is rendered as an additional note below the introduction; it does not replace the theme-managed résumé sections. Introduction width is controlled by the résumé rules in `assets/css/theme.css`.

Proof of Work uses `proof_get_resume_receipts()` to select up to four published, non-password-protected posts from the configured Projects category. It uses the same category slug setting as the Projects listing, including descendant categories through WordPress's category query. Posts are ordered by original publication date descending, then post ID descending for equal dates. Sticky status and later edits do not promote an older article.

Publishing an eligible article changes the selection automatically; unpublishing it removes it. Drafts, pending, future, private, trashed, password-protected posts, pages, and unrelated posts are excluded. Each entry uses its actual publication date, title, permalink, and a 28-word clean excerpt. The helper reads posts by ID without replacing the résumé page's outer loop. Fewer than four eligible articles produce only the available entries; a missing category or empty result hides Proof of Work rather than falling back to all posts. Normal production page-cache behavior still applies after publication changes.

## Shared footer

`footer.php` loads `template-parts/site/footer-meta.php` on pages using the standard theme footer. The related-site links are defined in that template, in this order: JimLunsford.net, Only Empowerment (`https://onlyempowerment.com/`), and Phoenix 2:33 LLC. Edit that template to change these links or their order.

These links are separate from the optional WordPress menu assigned to the `footer` location, the footer's Contact and policy links, and the homepage Follow settings. Removing Contact from Follow does not remove the footer Contact link.

## Excerpts and protected content

The shared clean-excerpt helper in `inc/helpers.php` honors WordPress password access before reading raw post text or manually supplied excerpts. Custom article decks and source/support fields use the same protection boundary in their template parts.

Nested Gutenberg excerpt cleanup excludes known subscription forms and CTAs without dropping ordinary narrative or executing shortcodes. Preserve the intended distinctions when revising this helper.

## Source and testing references

- `functions.php`: Theme setup, Customizer settings, and main-query hooks.
- `inc/helpers.php`: Shared helpers, excerpts, and content selection.
- `inc/projects-pagination-seo.php`: Projects-specific metadata and pagination handling.
- `page-resume.php`: Résumé layout and automatic Proof of Work rendering.
- `template-parts/site/footer-meta.php`: Shared footer links and metadata.
- `template-parts/`: Homepage, archive, and single-post presentation.
- [Testing guide](../tests/README.md): How these behaviors are verified in disposable environments.

Do not store production credentials, privileged server instructions, or private recovery material in this public repository.
