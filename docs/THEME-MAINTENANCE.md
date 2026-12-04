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

The identity hub's critical CSS (`proof_get_identity_hub_critical_css()` in `functions.php`) is printed inline on the front page only, like `assets/css/homepage-books.css`. Before 2.0.23 it was printed on every page, and other pages relied on its compact-footer rules at 720px and below; those rules now live in `assets/css/theme.css`. Put anything another page needs in `theme.css`, not in the critical CSS.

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

## Navigation and search

The masthead keeps one menu model at every width: the Menu button opens the primary menu as an overlay, Search inside the menu opens the search panel and focuses its field, Escape closes either and returns focus to a visible control, and a click elsewhere closes them. `assets/js/navigation.js` provides this behavior; it has no dependencies and initializes on `DOMContentLoaded`.

The inline script at the top of `header.php` adds a `js` class to `<html>`. It carries `data-no-optimize="1"` so an optimizer does not defer or combine it. Without that class, the `html:not(.js)` rules in `theme.css` show the menu as a row of links in the masthead's normal flow, hide the Menu and Search buttons, and show a plain Search link to the search page (`/?s=`) in their place. That is what readers see with JavaScript off.

The same script listens for a load error on the element with ID `proof-navigation-js` (WordPress's ID for the `proof-navigation` script) and removes the `js` class when the file cannot load, so a blocked or missing `navigation.js` also gets the in-flow menu. Two cases are not covered: if the file loads but fails while running, or if an optimizer delays it until the reader interacts, the menu stays closed behind a Menu button that does nothing yet. Content stays readable and nothing covers it. If an optimizer is enabled again, exclude `navigation.js` from delay and combine settings, or keep its script ID and its `DOMContentLoaded` start intact.

`search.php` shows the search form in the results header. A search without results adds the 404 page's recovery routes from `template-parts/site/recovery-routes.php`, which `404.php` also uses; edit those routes in that one file. Smooth in-page scrolling applies only when the reader's system does not ask for reduced motion.

## Presentation

Body text is 1.125rem, or 1.0625rem at 640px and below, which renders at 18px and 17px with the default 16px root size and follows the reader's browser text size. Use 700 as the heaviest text weight; nothing requests 800, and the browser suite checks this. Proof loads no web fonts itself: text uses the first available font in its stack, which starts with Noto Sans.

Archive introductions (`.proof-archive-description`: category archives, topic hubs, Projects and The Work) are limited to 62 characters per line above 640px and use the full column on phones. Version 2.0.23 restored that measure, reversing the full-width override added in 1.0.61.

## The Work

`/the-work/` uses `page-the-work.php`, either through the page slug `the-work` or by assigning the template. Its Recent Published Work list is not paginated, so `inc/the-work-pagination.php` returns a true 404 for `/the-work/page/N/` (N of 2 or more), as `inc/projects-pagination-seo.php` does for invalid Projects pages: no canonical guessing and no redirect. Page one and its canonical are unchanged. The same applies to any page that uses The Work template.

## Contact

The Contact form styles in `theme.css` (Fluent Forms field borders, error color and submit button; the Noptin email field; focus outlines, with the 2.0.18 contrast values) apply under the `proof-contact-page-body` body class. `proof_body_classes()` adds that class to the page with the slug `contact-jim-lunsford`, the address `proof_get_contact_url()` links to. Until 2.0.23 these rules keyed on `.page-id-9`, Contact's page ID on JimLunsford.com, which a rebuilt or imported Contact page would not keep. If the Contact address changes, update `proof_get_contact_url()` and the slug in `proof_body_classes()` together. Forms on other pages keep the plugins' own styles.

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
- `inc/the-work-pagination.php`: The Work's 404 for nonexistent listing pages.
- `assets/js/navigation.js`: Menu and search disclosure behavior.
- `template-parts/site/recovery-routes.php`: Recovery routes shared by the 404 page and searches without results.
- `page-resume.php`: Résumé layout and automatic Proof of Work rendering.
- `template-parts/site/footer-meta.php`: Shared footer links and metadata.
- `template-parts/`: Homepage, archive, and single-post presentation.
- [Testing guide](../tests/README.md): How these behaviors are verified in disposable environments.

Do not store production credentials, privileged server instructions, or private recovery material in this public repository.
