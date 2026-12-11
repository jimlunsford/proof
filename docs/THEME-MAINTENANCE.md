# Proof theme maintenance

This document records site-specific behavior for maintainers of Proof. It describes theme code and WordPress-facing settings, not server access, production deployment, backups, or recovery procedures.

Proof is designed for [JimLunsford.com](https://jimlunsford.com/). The latest source code and actual saved WordPress settings are authoritative when defaults or published content change.

## Homepage and Customizer

The homepage is an identity and discovery page. The hero's two buttons (`proof_identity_primary_button_*` and `proof_identity_secondary_button_*`, saved on JimLunsford.com as See What I Build and Read What I Write) are equal doors into building and writing: since 2.2.0 both use the filled primary style and share one width, side by side above 640px and stacked full width at 640px and below. Build / Write follows the hero. Start Here links then direct readers into the site's major areas, followed by Published Books, Open to Work, optional imagery and Follow.

Since 2.1.0 the homepage shows the same masthead as every other page, above the identity hub. **Appearance > Customize > Homepage: Identity > Hide the normal site header on the front page** (`proof_identity_hide_front_nav`) now defaults to off; before 2.1.0 it defaulted to on. Proof never writes this setting: a site that has not saved it shows the masthead, and a saved value is kept, so a site that saved it on still hides the masthead on the front page only. When it is on, `proof_is_front_header_hidden()` is true, `header.php` skips the masthead, and the body gets the `proof-front-nav-minimal` and `proof-front-header-hidden` classes, which give the identity hub its own top spacing (3.75rem, or 1.7rem at 720px and below) in `theme.css` and the critical CSS. With the masthead shown, the hub keeps its regular top padding (3rem, or 1.9rem at 720px and below).

The Open to Work copy and links live only in `template-parts/site/open-to-work.php` (`template-parts/home/opportunities.php` before 2.2.0). The homepage prints it after Published Books. Page one of Projects prints it after the project cards and before Project Notes, passing `array( 'context' => 'projects' )` for that page's section classes and its own heading ID, `proof-project-open-to-work-heading`. Since 2.4.0 its heading and two paragraphs are edited under **Appearance > Customize > Open to Work**: `proof_open_to_work_heading`, `proof_open_to_work_first_paragraph` and `proof_open_to_work_second_paragraph`, whose defaults come from `proof_get_open_to_work_defaults()` in `inc/helpers.php`. Since 2.6.0 the default first paragraph names publishing software where it named publishing systems; a first paragraph saved with the old default still prints as saved. They are plain text, escaped when printed. `proof_get_open_to_work_copy()` leaves out a blank paragraph and shows "Open to Work" for a blank heading. The links, classes and IDs stay in the template. Employment is the primary message; the default second paragraph offers selected project work, and before 2.4.0 it also offered speaking, training, and recovery or rebuilding conversations. Follow defaults to that heading and an empty Contact URL, avoiding a repeated contact link beside the opportunities section. Existing social setting identities and saved overrides remain intact; no database settings are migrated or deleted.

Follow's links are slots, edited under **Appearance > Customize > Homepage: Follow** and listed in `proof_get_identity_social_defaults()` in `inc/helpers.php`, in the order they print: Microblog, X, GitHub, LinkedIn, YouTube, Contact and Facebook. Each slot has a label and a URL, `proof_identity_social_{key}_label` and `proof_identity_social_{key}_url`, saved through `proof_sanitize_text_input()` and `proof_sanitize_url_input()`; a slot prints only when both are filled in, so a blank label or URL hides it and the links after it close the gap. The Customizer numbers the controls in slot order, "Link N label" and "Link N URL". Since 2.6.0 the YouTube slot (`youtube`, label "YouTube", URL `https://www.youtube.com/@jimlunsford`) follows LinkedIn as Link 5, so Contact and Facebook are now Links 6 and 7; their setting IDs and saved values are unchanged. Since 2.6.0 LinkedIn's default URL is `https://www.linkedin.com/in/lunsfordjim/` instead of `https://linkedin.com/in/jim-lunsford-63421a6`. A saved label or URL wins over its default.

The hero's identity line and short bio (**Homepage: Identity**, `proof_identity_line` and `proof_identity_bio`) and the author block's text on a post (**Single Posts: Author Block > Author block text**, `proof_author_block_text`) each have their default in two places: the helper that reads the setting in `inc/helpers.php` (`proof_get_identity_line()`, `proof_get_identity_bio()` and `proof_get_author_block_text()`) and the setting's Customizer `default` in `functions.php`. Change both together; `tests/identity-copy.php` fails when they differ. Their defaults changed in 2.6.0. A saved value still wins and is printed as saved.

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

The identity hub's critical CSS (`proof_get_identity_hub_critical_css()` in `functions.php`) is printed inline on the front page only, like `assets/css/homepage-books.css`. It repeats the hero button and Build / Write rules from `theme.css` and, since 2.3.0, the shared item rules (see Shared items below); change both together. `tests/shared-items.php` fails when the shared item rules in the two differ. Before 2.0.23 it was printed on every page, and other pages relied on its compact-footer rules at 720px and below; those rules now live in `assets/css/theme.css`. Put anything another page needs in `theme.css`, not in the critical CSS.

The cover IDs are JimLunsford.com defaults, not portable assets or required IDs for another installation. Before a separately authorized installation, verify the four attachments still exist and inspect saved overrides. Reverting to 2.0.16 restores its two-entry rendering; any new `three` and `four` values remain stored and unused until the newer theme is active again. Preserve theme mods and retain the previous theme package for rollback.

## Build / Write

Since 2.2.0 `template-parts/home/build-write.php` follows the hero with two columns. What I'm Building lists the first three cards of `proof_get_visible_project_cards()`, which are the cards the Projects page shows, in its order: card order, or since 2.5.0 the order the cards' positions set (see Card order under Projects below). Each shows its title, since 2.4.0 its status line, its description as plain text trimmed to 25 words by `proof_get_project_card_summary()`, and its link row, with Build Notes when it has them (see Projects below), and the column ends with All Projects. Latest Writing is `template-parts/home/latest-writing.php` (named `latest-work.php` before 2.3.0), given the section's query, and ends with All Writing, which leads to `proof_get_the_work_url()`. `proof_get_identity_build_write_count()` sets the three.

Above 880px the columns are equal and side by side, each at least 400px wide in the 880px identity container. At 880px and below they stack, building first. A column with nothing to show is not printed and the other spans the section; with neither, the section is omitted.

## Automatic Latest Work

The section's visible heading is "Latest Writing" since 2.1.0. Its code, element IDs (`proof-identity-latest-work-title`) and setting names keep the Latest Work name. Since 2.3.0 its template part is `template-parts/home/latest-writing.php`; before that it was `template-parts/home/latest-work.php`. Since 2.2.0 it is Build / Write's right-hand column instead of a section after Published Books, and each post's category label sits above its title at every width. Since 2.3.0 each post is a single-destination row (see Shared items): its title is its only link, the label is plain text, and the excerpt sits below the title.

`proof_get_identity_latest_work_query( $count )` selects up to `$count` published WordPress posts (five when no count is given; the homepage asks for three), ordered by original publication date, newest first. Every category, including Projects and featured posts, is eligible. Sticky status and later edits do not override that publication ordering.

Drafts, pending posts, scheduled posts not yet published, private posts, pages, custom post types, and trashed posts do not enter Latest Work. The column is omitted when no eligible posts exist. Queries restore WordPress post data after rendering.

Latest Work is distinct from Recent Work, curated featured posts, and category archives. The old manually curated Selected Work controls are no longer registered or read. Existing `proof_identity_latest_work_*` values remain stored but are not migrated or removed by theme updates.

## Law Enforcement & Corrections

The archive is the normal WordPress category at `/category/law-enforcement-corrections/`. The editable category description supplies its introduction. The published post with slug `why-i-loved-the-work` serves as its initial Start Here destination and featured story.

When that story is the category's only published article, it stays in the main WordPress category query to preserve indexability and canonical metadata. The page renders it once under Featured Stories and does not display an empty Recent Stories section.

When more articles are published, the featured story is excluded from the ordinary recent feed and normal 12-post pagination resumes. An unpublished featured story is not displayed as a published recommendation.

This is an intentional interaction with WordPress's main query and The SEO Framework; do not replace it with a separate query without equivalent route and metadata tests.

## Projects

The custom `/projects/` listing displays six published articles per page, separate from its curated project cards. Its special paginated canonical, Open Graph, schema, and 404 behavior lives in `inc/projects-pagination-seo.php`. The Redirection plugin owns the page-one legacy alias from `/category/projects/`; deeper legacy offsets are handled by the theme.

**Established archive presentation standard:** Recovery Standards and Discipline Dispatch are the visible reference for paginated archive layouts. The public H1 remains the plain archive name on every valid page. Page numbers belong in the browser's document title, not the visible H1; do not add a redundant "overview" link to continuation pages. On page one, retain the full approved introduction and any curated or featured cards. On later pages, omit repeated introductory and curated sections and begin the article listing beneath its normal section heading. For Projects, page one retains all its visible curated project cards (up to five since 2.5.0) and, since 2.2.0, Open to Work between the cards and Project Notes; pages 2 and later retain the "Projects" H1 and "Project Notes" listing without the overview link. Preserve native pagination, post order, canonicals, Open Graph URLs, WebPage schema, ReadAction targets, category redirects, and out-of-range 404 responses. Any deliberate change to this convention requires founder approval and browser evidence comparing the established category archives.

**Project cards.** Five cards (four before 2.5.0) are maintained under **Appearance > Customize > Projects Page: Cards**. Their keys (`bonumark_stream`, `carceris`, `bonumark`, `capsarium` and, since 2.5.0, `fifth`) are persistent setting identities, not project names: saved values hold different projects than the keys suggest, so never rename them. Each card has `enabled`, `title`, `description`, `link_label`, `url`, since 2.2.0 `source_url`, since 2.4.0 `status` and `notes_tag`, and since 2.5.0 `position` settings (`proof_project_{key}_{field}`); the source URL is sanitized with `esc_url_raw()` through `proof_sanitize_url_input()`. The `fifth` card defaults to hidden with every field empty, so until it is filled in and **Show Card 5** is checked it shows nothing anywhere; filled in, it behaves exactly like the other four. The page lists every enabled card with a title or a description, in the order below, and the homepage shows the first three of them. Titles are plain text; since 2.3.0 the cards on both pages are shared multi-link items (see Shared items). Below the description, `template-parts/projects/card-links.php` prints the links from `proof_get_project_card_links()`: the card URL, labeled with the saved link label, or "Visit Site" when that is blank, or "Source" when the URL is on github.com or www.github.com and there is no source URL; then the source URL, labeled "Source". Links without URLs are left out, so a card without URLs has no link row. Each link's accessible name adds the card title, as in "Source: Example".

**Card order.** Since 2.5.0 each card has a position (**Card N position**, right after **Show Card N**): a blank choice, shown as a dash, which is no position and the default, or a number from 1 to 5. `proof_get_project_cards()` returns the cards sorted by `proof_sort_project_cards()`, and everything that lists cards uses that order: the Projects page, What I'm Building and the Build Notes title lookup. A card with a position takes that place in the list of all five cards, counting hidden ones; the cards without a position keep card order (`bonumark_stream`, `carceris`, `bonumark`, `capsarium`, `fifth`) and fill the places left; cards with the same position keep card order between them. With no position saved, the order is card order, exactly as before 2.5.0. Hidden cards hold their places but are not shown, so the shown cards keep the same order. Examples: card 5 at position 1 gives card 5, 1, 2, 3, 4, and What I'm Building shows cards 5, 1 and 2; card 1 at position 3 gives cards 2, 3, 1, 4, 5. To put a new project first, fill in a card, check **Show Card**, and set its position to 1; to set the whole order, give every card a different position. A saved value that is not a whole number from 1 to 5 counts as no position.

**Status lines and Build Notes.** Since 2.4.0 a card's status (**Card N status**, after its title control) is a short plain-text line, such as "v0.8.2 · November 2026". `template-parts/projects/card-status.php` prints it right under the card title on both pages, as `p.proof-project-card-status`: small and muted, not a heading or a link. A blank status prints nothing. Its CSS is in `theme.css` and repeated in the homepage's critical CSS. A card's notes tag (**Card N Build Notes tag**, after its source URL control) is the slug of a post tag from **Posts > Tags**, saved through `proof_sanitize_slug_input()`, which applies `sanitize_title()`. `proof_get_project_card_notes_url()` returns the tag's archive URL only when the tag exists and has at least one published post; then the link row ends with "Build Notes", named "Build Notes: {card title}". A blank tag, a tag that does not exist and a tag without published posts add nothing, so the link never leads to a 404 or an empty archive. To start a card's Build Notes, tag a post and save the tag's slug on the card; the link appears once a tagged post is published.

On that tag's archive, `proof_get_build_notes_card()` finds the card: the cards the Projects page shows come first, in its order, then hidden cards, so a tag that two cards name takes the first one shown, and a hidden card still titles its tag's archive. `proof_archive_title()` then titles the archive "Build Notes: {card title}" (`proof_get_build_notes_title()`), and `archive.php` adds an All Projects link (`p.proof-link-row.proof-build-notes-links`) to Projects under the title. The posts are listed as on any tag archive, and since 2.5.2 without their category label (see Presentation). Other tag archives and category archives are unchanged. The browser's document title is left to The SEO Framework, which shows "Tag: {tag name}" before the site name as on any tag archive; a different title can be saved in the tag's own SEO settings.

**Project Notes category.** The posts under the cards, and the résumé's Proof of Work, come from the category whose slug is saved in **Projects Page: Writing > Project writing category slug** (`proof_projects_writing_category_slug`, default `projects`). Since 2.5.0 it is saved through `proof_sanitize_slug_input()` instead of `sanitize_title()`: the Customizer passes the setting object as a second argument, which `sanitize_title()` returns when the value holds no slug, so saving the field empty stored that object. Now an empty field saves as an empty string, and `proof_get_projects_writing_category_slug()` reads anything that is not a slug as `projects`. When a setting's sanitizer is a core function that takes a second parameter, wrap it in a function that passes the value alone, as `proof_sanitize_slug_input()` and `proof_sanitize_url_input()` do; `absint()`, which takes one, is named directly.

**Current taxonomy boundary:** The Projects listing can include descendant category posts, but its page-count and invalid-page checks use the parent category's direct published count. The site's current category structure is flat. Introducing child categories requires a separate correction and tests for the shared eligibility/count rule.

## Résumé

The résumé is rendered by `page-resume.php`. Its headline, summary, availability line, capabilities, selected projects, experience, technical experience, and training come from the `proof_get_resume_*()` helpers in `inc/helpers.php`. Maintain those sections in the theme source. WordPress page-editor content, when present, is rendered as an additional note below the introduction; it does not replace the theme-managed résumé sections. Introduction width is controlled by the résumé rules in `assets/css/theme.css`. The header's links are Contact, GitHub, Projects and Writing; since 2.4.0 the last is labeled "Writing" instead of "The Work" and still leads to The Work (`proof_get_the_work_url()`).

Selected Work comes from `proof_get_resume_selected_work()`: each entry has a label, a title, a description and its links, which `page-resume.php` prints in that order, the links separated by a middle dot. Since 2.6.0 it lists Free Country first (labeled Browser Game, with Source Code and Project Website links), then Bonumark Stream, Legend of the Green Dragon: Resurrection, Only Empowerment and Proof, the order the site's other project lists use; before 2.6.0 it listed Bonumark Stream, Only Empowerment, Legend of the Green Dragon: Resurrection and Proof. 2.6.0 also rewords the headline, the summary's first two sentences, the Selected Work introduction and the Opportunities line; the [changelog](../CHANGELOG.md) quotes each before and after.

Proof of Work uses `proof_get_resume_receipts()` to select up to four published, non-password-protected posts from the configured Projects category. It uses the same category slug setting as the Projects listing, including descendant categories through WordPress's category query. Posts are ordered by original publication date descending, then post ID descending for equal dates. Sticky status and later edits do not promote an older article.

Publishing an eligible article changes the selection automatically; unpublishing it removes it. Drafts, pending, future, private, trashed, password-protected posts, pages, and unrelated posts are excluded. Each entry uses its actual publication date, title, permalink, and a 28-word clean excerpt. The helper reads posts by ID without replacing the résumé page's outer loop. Fewer than four eligible articles produce only the available entries; a missing category or empty result hides Proof of Work rather than falling back to all posts. Normal production page-cache behavior still applies after publication changes.

## Navigation and search

The masthead has two layouts for the primary menu, chosen by `assets/js/navigation.js`, which has no dependencies and initializes on `DOMContentLoaded`:

- **Inline.** Above 640px, a menu without submenus is shown as a row of links with a visible Search button, to the right of the site title. The script adds `is-inline` to `.proof-masthead`, measures the row, and keeps it only if the row ends inside the masthead; otherwise it removes the class before the next paint. It measures again when the window is resized and once fonts have loaded. Until the script runs, the masthead shows the Menu button, so on a slow first visit the links can appear a moment after the page. The links and Search never wrap (`white-space: nowrap`), so a row that does not fit is never shown wrapped onto a second line or over the title. Search is part of the row: if it does not fit, the whole menu moves behind the Menu button.
- **Menu button disclosure.** A menu with any submenu (the walker prints a nested `ul`), a flat menu that does not fit beside the title, and every menu at 640px and below. The Menu button opens the primary menu as an overlay, and Search inside it opens the search panel.

Whether a flat menu fits depends on the length of its labels, the site title and tagline, and the reader's font and window. With the five planned links (Writing, Books & Frameworks, Projects, About, Work With Jim) and the default tagline, the test browser keeps them inline in windows at least 1,002 pixels wide; narrower windows get the Menu button. Adding a link or lengthening a label or the tagline raises that width, and a submenu always selects the Menu button.

In both layouts, the Search button opens the search panel and focuses its field, Escape closes the menu or the panel and returns focus to a visible control (the inline Search button, otherwise the Menu button), and a click elsewhere closes them. If the window narrows while focus is on an inline link, focus moves to the Menu button. WordPress marks the current page's menu item with `current-menu-item` and `aria-current="page"`; Proof underlines that link in the rule color in every layout.

Edit the menu under **Appearance > Menus** (primary location). Proof does not read the menu's name or item count; only whether it has submenus and whether it fits.

The inline script at the top of `header.php` adds a `js` class to `<html>`. It carries `data-no-optimize="1"` so an optimizer does not defer or combine it. Without that class, the `html:not(.js)` rules in `theme.css` show the menu as a row of links in the masthead's normal flow, hide the Menu and Search buttons, and show a plain Search link to the search page (`/?s=`) in their place. That is what readers see with JavaScript off.

The same script listens for a load error on the element with ID `proof-navigation-js` (WordPress's ID for the `proof-navigation` script) and removes the `js` class when the file cannot load, so a blocked or missing `navigation.js` also gets the in-flow menu. Two cases are not covered: if the file loads but fails while running, or if an optimizer delays it until the reader interacts, the menu stays closed behind a Menu button that does nothing yet. Content stays readable and nothing covers it. If an optimizer is enabled again, exclude `navigation.js` from delay and combine settings, or keep its script ID and its `DOMContentLoaded` start intact.

`search.php` shows the search form in the results header. A search without results adds the 404 page's recovery routes from `template-parts/site/recovery-routes.php`, which `404.php` also uses; edit those routes in that one file. Smooth in-page scrolling applies only when the reader's system does not ask for reduced motion.

## Labels

Since 2.5.1 every label a visitor reads or hears is in title case: link and button labels, card links, kickers, section and archive headings, navigation and landmark names, headings only screen readers get, and accessible names built from a label, such as "Build Notes: {card title}". Capitalize every word, including "To" before a verb, except a, an, the, and, but, or, nor and the short prepositions at, by, for, in, of, on, to and as, unless one is the first or last word, and keep proper names and product names as they are. Headings are title-cased even when written as short sentences, as The Work's Start Here heading is: "New Here? Start Here." Sentences and messages ("Nothing found."), descriptions, form placeholders and Customizer admin text stay as written, except admin text that quotes a visitor label, such as **Card N Build Notes tag**. `tests/title-case-labels.php` holds every label the theme prints to this rule, so a new label that breaks it fails CI. The list of labels 2.5.1 changed is in the [changelog](../CHANGELOG.md).

A label saved in the Customizer wins over its default and is printed as saved, so a new default changes nothing where the setting is saved, and the theme never rewrites saved settings. These settings had sentence-case defaults before 2.5.1; where one was saved with its old default or another sentence-case value, retype it under **Appearance > Customize**:

- **Homepage: Identity > Primary button label** (`proof_identity_primary_button_label`, old default "Visit the microblog"; JimLunsford.com saves See What I Build).
- **The Work Page: Start Here > The Work section heading** (`proof_start_here_heading`, old default "New here? Start here.").
- **The Work Page: Problem Routing > The Work problem routing heading** (`proof_problem_routing_heading`, old default "Start with the Problem You Are Facing") and the six route titles (`proof_problem_route_{relapse,empty,trust,identity,dependency,discipline}_title`, old defaults "Relapse and instability", "Empty early recovery", "Broken self-trust", "Identity collapse", "Recovery without dependency" and "Need more structure and discipline").
- **Single Posts: Author Block > Author block link label** (`proof_author_block_link_label`, old default "Read the full about page").
- **Projects Page: Cards > Card N link label** (`proof_project_{key}_link_label`): any label saved in sentence case. A blank one shows "Visit Site" (or "Source" for a github.com URL without a source URL).

## Presentation

Since 2.5.1 no archive prints a kicker above its title. `archive.php` (tag, Build Notes, date and author archives) printed "Archive" there before; its header now starts with the title, as a category archive's does (`category.php` with `template-parts/archive/archive-intro.php`), and both are the first block of `.proof-archive-layout`, so their titles start at the same place. Below the title, `archive.php`'s header keeps its 1.4rem bottom margin from `proof-section-heading`, which a category archive's header (`proof-archive-header`) does not have. The kickers left are the posts page's (Latest Writing) and a Topic Hub page's (Topic Hub, and Start Here Path over Core Reading); a post feed item's category label also uses the kicker style.

A post feed item (`template-parts/archive/post-feed.php`) prints its post's primary category above the title (`p.proof-kicker.proof-kicker-linked.proof-item-label`) unless the `proof_show_feed_category` query var is false. A template that lists posts of one category or one subject sets it to false before its loop and clears it with `null` after, so the next list shows labels again: category archives (`category.php`), Projects' Project Notes (`page-projects.php`), The Work's Recent Published Work (`template-parts/work/recent-published.php`) and, since 2.5.2, tag archives, Build Notes archives among them (`archive.php`, when `is_tag()`). Before 2.5.2 every card on a Build Notes archive read "Projects". Date and author archives keep the label, because their posts mix categories, and so do search results. Clear the var unconditionally, after the loop and after any empty branch, as `archive.php` does just before `get_footer()`. Without the label the card's title is its first line, 1rem below its top rule, so a tag archive's cards are a category archive's; no CSS depends on the label.

Body text is 1.125rem, or 1.0625rem at 640px and below, which renders at 18px and 17px with the default 16px root size and follows the reader's browser text size. Use 700 as the heaviest text weight; nothing requests 800, and the browser suite checks this. Proof loads no web fonts itself: text uses the first available font in its stack, which starts with Noto Sans.

Archive introductions (`.proof-archive-description`: category archives, topic hubs, Projects and The Work) are limited to 62 characters per line above 640px and use the full column on phones. Version 2.0.23 restored that measure, reversing the full-width override added in 1.0.61.

## Shared items

Since 2.3.0 every place to go and everything to read uses one component, defined once in `assets/css/theme.css` and repeated in the homepage's critical CSS. Add its classes beside an element's own classes; keep the old classes, IDs and settings, since other code may target them.

- `proof-item` with `proof-item--card` is a card in a grid (`proof-route-grid`, `proof-start-grid`, `proof-pillar-grid`, `proof-project-grid`, `proof-post-feed`), and with `proof-item--list` a row in a single column (`ul.proof-item-list`). Items are set apart by a thin top rule in the soft border color; there are no boxes, shadows or backgrounds. The grids keep their own columns.
- `proof-item--destination`: an item that goes to one place. Its title (`proof-item-title`) holds its only link (`a.proof-item-link`), whose `::after` covers the whole item, so the item is clickable anywhere and the link's name is the title. An arrow follows the title. Hover and focus underline the title; keyboard focus rings the whole item. Put no other link in such an item: the cover would sit over it. Used by the route cards, The Work's start cards, post feed items (`template-parts/archive/post-feed.php`), the homepage's Start Here and Latest Writing, and series navigation.
- `proof-item--links`: an item with several links. Its title is plain text and its links sit in a `p.proof-project-card-links` row below. Used by the project cards on Projects and in What I'm Building, and The Work's pillars.
- `proof-item-label` (an uppercase category label) and `proof-item-meta` (dates, reading times, post counts) share one small, muted style; `proof-item-description` holds descriptions and excerpts in the secondary text color.

Titles use the text color at weight 700, one size for cards and one for rows, and never the link blue. Book cards, the résumé, the footer, social links and buttons have their own styles. There is no "Read more" link anywhere; the title is the link.

## Series navigation

Since 2.3.0 a single post in a series shows previous and next links after the post content and before About This Writing, from `template-parts/post/series-nav.php`. A series is a category whose slug is listed in **Appearance > Customize > Single Posts: Series > Series category slugs** (`proof_series_categories`), separated by commas; the default is `recovery-standards,discipline-dispatch`. The setting is saved as valid slugs, and an empty value turns series navigation off. Use category slugs from **Posts > Categories**, not names.

`proof_get_post_series()` picks the post's primary category (`proof_get_primary_category()`, the first of its categories by name) when that is a series, otherwise the first of its categories that is one. `proof_get_series_navigation()` then orders that one category's own published posts by publish date, oldest first, with the post ID breaking ties: Previous is the older neighbor and Next the newer. `get_adjacent_post()` is not used, because with `in_same_term` it follows every category the post is in, so a post in two series could lead into the other. Posts filed only in a child category are not part of the series, and the count in "All <Series> Posts (<count>)" is the series' own published posts, which can be fewer than the category archive lists when the category has children. The block is a `nav` element named "<Series> Series", in the shared list style. Noptin's subscribe form, which the plugin adds inside the post content, stays above it.

## The Work

`/the-work/` uses `page-the-work.php`, either through the page slug `the-work` or by assigning the template.

Since 2.1.0 the page has a "Browse All Writing" section after the Start Here cards and before the problem routes, from `template-parts/work/browse-all.php`. `proof_get_writing_categories()` in `inc/helpers.php` lists every category with at least one published post, leaving out the configured Projects category (`proof_projects_writing_category_slug`, `projects` by default) and any categories beneath it, whose posts the Projects page lists. Categories are ordered by published post count, most first, then by name. Each card shows the linked category name, its post count and its description from **Posts > Categories**, as plain text trimmed to 28 words like excerpts; a category without a description shows only its name and count. New categories appear automatically once they have a published post, and a category whose posts are all drafts, scheduled or private stays out. Edit names and descriptions in WordPress, not in the theme. The section uses the route-card grid of the problem routes below it.

The start cards, the Browse All Writing cards, the problem routes and Recent Published Work are single-destination cards, and the pillars are multi-link cards, with their links in a row instead of a bulleted list (see Shared items). A start card with a title and a URL is one link, so any link saved in its description (**The Work Page: Start Here** in the Customizer) shows as text; a card without a URL keeps a plain title and its description's links.

Its Recent Published Work list comes from `template-parts/work/recent-published.php`, which was `template-parts/home/latest-writing.php` before 2.3.0. It is not paginated, so `inc/the-work-pagination.php` returns a true 404 for `/the-work/page/N/` (N of 2 or more), as `inc/projects-pagination-seo.php` does for invalid Projects pages: no canonical guessing and no redirect. Page one and its canonical are unchanged. The same applies to any page that uses The Work template.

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
- `assets/js/navigation.js`: Inline menu fit, and the Menu and search disclosure behavior.
- `template-parts/work/browse-all.php`: The Work's Browse All Writing index.
- `template-parts/work/recent-published.php`: The Work's Recent Published Work.
- `template-parts/home/latest-writing.php`: The homepage's Latest Writing column.
- `template-parts/post/series-nav.php`: Previous and next inside a series.
- `template-parts/projects/card-links.php` and `template-parts/projects/card-status.php`: A project card's link row and its status line, on Projects and in What I'm Building.
- `template-parts/site/open-to-work.php`: Open to Work, on the homepage and Projects.
- `template-parts/site/recovery-routes.php`: Recovery routes shared by the 404 page and searches without results.
- `page-resume.php`: Résumé layout and automatic Proof of Work rendering.
- `template-parts/site/footer-meta.php`: Shared footer links and metadata.
- `template-parts/`: Homepage, archive, and single-post presentation.
- [Testing guide](../tests/README.md): How these behaviors are verified in disposable environments.

Do not store production credentials, privileged server instructions, or private recovery material in this public repository.
