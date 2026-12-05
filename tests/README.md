# Testing Proof

Proof has quick offline checks and deeper disposable WordPress integration and browser tests. The suites answer different questions; a passing offline test does not establish real WordPress routing, plugin integration, or browser behavior.

**Never run fixture-writing tests against JimLunsford.com or any existing WordPress installation containing real content.**

## Test inventory

| Check | Command | What it verifies |
| --- | --- | --- |
| Published Books, offline | `php tests/homepage-books.php` | Settings defaults, selection, escaping, accessible link names, output contracts |
| Law Enforcement, offline | `php tests/law-enforcement-category.php` | Stubbed category query and template contracts |
| Projects pagination/SEO, offline | `php tests/projects-pagination-seo.php` | Route mapping and metadata transformations using fixture arrays |
| Project cards, offline | `php tests/project-cards.php` | Card defaults and keys, source URLs, link labels and accessible names, visible-card selection, status lines, Build notes links and archive titles, the shared Open to Work part and its settings, the résumé header, and template order |
| Shared items, offline | `php tests/shared-items.php` | The homepage's critical CSS against the shared item rules in `theme.css`, removed rules, each card and list template's shared classes and links, no "Read more", and that every template part a theme file asks for exists |
| Latest Writing, WordPress | `PROOF_TEST_WP_ROOT=/path/to/disposable/wordpress php tests/homepage-latest-writing.php` | Actual post selection, publication dates, featured/sticky behavior, statuses, query restoration, the query helper's count |
| Excerpts, WordPress | `PROOF_TEST_WP_ROOT=/path/to/disposable/wordpress php tests/excerpts.php` | Password access, public summaries, nested Gutenberg blocks, shortcode handling |
| Résumé feed, WordPress | `npm --prefix tests/seo-integration test` | Automatic four-article selection, publication transitions, eligibility, excerpts, and outer-loop preservation within the HTTP runner |
| WordPress + SEO Framework HTTP | `npm --prefix tests/seo-integration test` | Real HTTP status, canonical, robots, Open Graph, schema, redirects, membership, The Work pagination 404s, search recovery routes, page-scoped CSS and body classes, the homepage header setting, The Work's writing index, the project card source URL setting, Build / Write, Open to Work on Projects, series navigation and its setting, the renamed template parts, no "Read more" on any page, project card status lines and Build notes with their settings and archives, Open to Work's settings, and the résumé header |
| Chromium browser acceptance | `npm --prefix tests/seo-integration run browser` | Keyboard behavior, inline and Menu button header layouts, the no-JavaScript menu, reduced motion, accessible link names, destinations, ordering, responsive layouts, Contact form styles, the hero buttons, Build / Write, project card links, Open to Work on the homepage and Projects, the shared item on every page type that uses it, series navigation, and status lines, Build notes, tag archives and the résumé header with keyboard focus |

Run the commands from the repository root, except where the setup instructions below use `cd`.

## Quick offline checks

These suites use stubbed WordPress functions and need an appropriate local PHP CLI environment:

```sh
php tests/homepage-books.php
php tests/law-enforcement-category.php
php tests/projects-pagination-seo.php
php tests/project-cards.php
php tests/shared-items.php
```

The `Theme checks` GitHub Actions workflow runs PHP lint, JavaScript syntax checks, and the five offline suites on PHP 7.4 and 8.3. It also runs isolated WordPress/SEO HTTP integration against both pinned stacks below and Chromium browser acceptance against the pinned `current` stack. Each integration run uses a disposable local WordPress database, never the live site. Integration failures fail the workflow; captured test evidence is retained briefly as a GitHub Actions artifact.

## WordPress CLI integration tests

Use a genuinely disposable, empty local WordPress installation with the current Proof checkout active. These tests need PHP CLI and the PHP DOM extension.

The test-only `wp-config.php` must establish:

- `WP_ENVIRONMENT_TYPE` as `local`.
- `PROOF_DISPOSABLE_TEST_SITE` as boolean `true`.

The suites refuse to run when that flag is absent, the environment is not local, the Proof checkout is not active, or existing content is present. They create and remove synthetic posts, categories, and other test state in that **disposable database**.

```sh
PROOF_TEST_WP_ROOT=/absolute/path/to/disposable/wordpress php tests/homepage-latest-writing.php
PROOF_TEST_WP_ROOT=/absolute/path/to/disposable/wordpress php tests/excerpts.php
```

The Latest Writing suite (`tests/homepage-latest-writing.php`, named `homepage-latest-work.php` before 2.3.0, when the template it renders was renamed) covers publication order, featured and sticky posts, category eligibility, unpublished statuses, live query restoration, saved legacy settings, and rendering. Since 2.2.0 it renders the three posts that Build / Write's Latest Writing column shows, with its All writing link, and checks that the query helper takes a count and still selects five when given none. Since 2.3.0 it checks that each post is a single-destination row whose only link is its title.

The excerpt suite covers missing, incorrect, and valid native password cookies; public excerpts; relevant listing surfaces; protected deck/source fields; nested block filtering; safe shortcode removal; and presentation escaping.

Use a fresh disposable installation for each suite if the test harness requires an empty database. Do not put the disposable-test flag on a real site.

## Real HTTP and browser integration with WordPress Playground

Requirements: Node.js 24.18 or newer, npm 11.16 or newer, Git, and tar. The test-only packages are declared and version-pinned in `tests/seo-integration/package.json` and its lockfile.

```sh
cd tests/seo-integration
npm ci
npm test                              # pinned current stack
PROOF_TEST_STACK=legacy npm test      # historical regression stack
npm exec -- playwright install chromium
npm run browser                       # pinned current WordPress stack
```

The runners create local WordPress Playground instances and dispose of them afterward. They do not use an existing site, database, or production credentials.

The HTTP runner uses PHP 8.3, SQLite, and Redirection 5.10.1, with two checksum-pinned WordPress/SEO stacks:

| Stack | WordPress | The SEO Framework | Purpose |
| --- | --- | --- | --- |
| `current` (default) | 7.1.4 | 5.2.1 | Pinned regression baseline matching the site as verified on November 16, 2026 |
| `legacy` | 7.1.3 | 5.2.0 | Preserve reproducibility of the earlier accepted regression evidence |

Set `PROOF_TEST_STACK=legacy` for either the HTTP or browser runner to use the older stack. Invalid values fail before fixture writes. The HTTP runner uses the supported `cgi-fcgi` SAPI so Redirection handles actual HTTP redirects. Pinned download SHA-256 values are checked before WordPress is initialized. The `current` name identifies the default pinned regression stack; it does not automatically track production upgrades. These runs do not connect to the production database, theme, or files. Verify live versions separately before claiming production version parity.

It covers Law Enforcement's sole-feature, additional-article, and unpublished-feature states; valid and invalid Projects pages; legacy category aliases; an unrelated archive; real canonical/indexability output; schema references; and exact article membership.

Since 2.0.23 it also covers The Work, both by its `the-work` slug and by template assignment: page one keeps its self canonical, indexability, WebPage schema and membership, and `/page/2/`, `/page/3/` and `/page/99/` return genuine 404s without canonical guessing. It checks that the `proof-contact-page-body` class appears only on `/contact-jim-lunsford/`, that the identity hub's critical CSS is printed on the homepage and on no other page tested, that the `js` class script carries `data-no-optimize="1"`, and that the plain no-JavaScript Search link leads to a working search page. A search without results must show the 404 page's search form and exactly its recovery routes. The robots values of both search pages are printed for review, not asserted.

Both HTTP stacks also invoke `proof_seo_fixture_resume_feed()` in `tests/seo-integration/fixtures.php`. Its 22 real-WordPress checks cover the four newest Projects articles, sticky and modification-date behavior, unpublished statuses, unrelated posts, pages, password protection, publishing and unpublishing, title/date/excerpt output, outer-loop preservation, and missing, empty, or undersized categories. The publication check verifies replacement of the oldest displayed article without manual cache clearing inside the disposable WordPress instance. It does not verify production page-cache invalidation. These are feed behavior checks, not a separate browser audit of the résumé layout.

Since 2.1.0 the HTTP runner checks that the homepage prints the masthead by default and is headed "Latest Writing". It then saves `proof_identity_hide_front_nav` as true, as false, and removes it, and checks the Customizer default (false), the masthead, the header-hidden body classes and that other pages keep the masthead in each state. After every other check it adds writing categories, including a tie on post count, an empty category, draft-only and scheduled-only categories, a category beneath Projects, and a description stored with markup that WordPress's own save filter would remove. `proof_seo_fixture_writing_index()` then makes 18 real-WordPress checks of `proof_get_writing_categories()` and its template part: order, counts, exclusions, plain-text and trimmed descriptions, escaping of hostile names and links injected through filters, a reconfigured or missing Projects category, a new category appearing after its first post, and no section without categories. The runner also checks the rendered index on both The Work pages over HTTP: names, counts, links, exclusions, and its place between Start Here and the problem routes.

Since 2.2.0 both HTTP stacks also invoke `proof_seo_fixture_build_write()`. Its 64 real-WordPress checks cover the Customizer: each card's `proof_project_{key}_source_url` setting, sanitized with `esc_url_raw()`, and its control right after the card URL's, with the other card and hero setting names unchanged. The fixture then saves the hero buttons and four synthetic cards, creates three newer posts, and renders Build / Write: column order and headings, the first three visible cards with trimmed plain-text descriptions, link labels and accessible names, the three newest posts, All projects and All writing, the query helper's count, a column left out when it has nothing to show and the section when neither has, hidden and empty cards, and escaping. Over HTTP the runner checks the hero's two identical primary buttons, the homepage order (hero, Build / Write, Start Here, Published Books, Open to Work), a single Latest Writing heading, the homepage Open to Work markup exactly as in 2.1.0, and the critical CSS; on Projects, plain card titles, each card's link row, full descriptions, and Open to Work between the cards and Project Notes on page one and on no later page. It then deletes the posts and restores the settings.

Since 2.3.0 both HTTP stacks check the renamed template parts: `locate_template()` finds `template-parts/home/latest-writing.php` and `template-parts/work/recent-published.php` and no longer finds `template-parts/home/latest-work.php`, and the homepage and both The Work pages contain, byte for byte, what each part renders on its own. Every saved page is checked for "Read more" and for any single-destination item with a link besides its title. After the writing index, `proof_seo_fixture_series()` adds posts around the Recovery Standards and Discipline Dispatch fixtures, inserted out of date order: two that share a publish time, one in both series, one whose primary category is not a series, one only in a child category, and draft, pending, private and scheduled ones. Its 49 real-WordPress checks cover the `proof_series_categories` setting (registration, default, control, and sanitizing to unique valid slugs), Previous, Next, count and archive link for every post, a post in two series staying in its primary series where `get_adjacent_post()` would leave it, posts outside any series, unpublished posts, the setting emptied, unknown or changed, the template part's rows, labels and links, and escaping. Over HTTP the runner then requests the first, middle, tied and last posts, the non-series primary and two-series posts, and three posts outside any series, and checks each series block's name, rows, labels, `rel` values, links and count, and its place after the post content and before About This Writing; the archive link; and the block hidden with an empty setting and shown again once the setting is removed.

Since 2.4.0 both HTTP stacks also invoke `proof_seo_fixture_build_notes()`, after Build / Write's checks and before its cleanup. Its 75 real-WordPress checks cover the Customizer: the Open to Work section, its three settings, defaults, controls and sanitizing, and each card's `proof_project_{key}_status` and `proof_project_{key}_notes_tag` settings, with their controls after the card's title and source URL, and a notes tag saved through `sanitize_title()`, so a value with nothing usable saves as an empty string. The fixture creates a notes tag with three published posts, a tag whose posts are draft, pending, private, scheduled or trashed, an ordinary tag and a category whose slug a card saves as its notes tag, and moves one post through every status, checking after each step that Build notes appears only while a post is published. A tag name typed with an accent must save as the tag's slug and find it. The fixture renders each card's link row and status line and What I'm Building, finds each tag's Build notes card and title (none for the ordinary tag or the category), and renders Open to Work on both pages with default, saved and blank copy, escaped. Over HTTP the runner checks the cards on Projects and in What I'm Building: each status line right under its title, Build notes after Visit site and Source on the one card whose tag has published posts, its accessible name, and the critical CSS rule. It then requests the Build notes archive (its title, All projects link and three posts, newest first, in the shared item, with The SEO Framework's document title unchanged), the empty notes tag (200, titled, no posts), a notes tag that does not exist (404), an ordinary tag and the category (their own titles, no Projects link); Open to Work in four states on both pages; and the résumé header's Contact, GitHub, Projects and Writing links.

The test also uses the exact original failing 2.0.14 source commit as a historical negative control. Keep the relevant Git history available. An expected negative-control failure is not a failure of the current source version.

The browser runner uses Chromium on disposable content at widths 1365, 768, 430, 390, and 360 pixels (plus 1024 for the header, and the dedicated 320-pixel long-link regression). It exercises real Tab, Enter, Escape, and click interactions, all four book-link accessible names and destinations, loaded covers, consistent card geometry, search focus, section order, and horizontal overflow. The fixture verifies actual Customizer registration with stable setting identities and display-position labels.

Since 2.0.23 the menu and search interaction checks run on an article as well as on Projects. At 1365 and 390 pixels, the article is also loaded with JavaScript disabled and with `navigation.js` blocked: the menu must sit in the masthead's normal flow, cover neither the title nor the first paragraph, hide the Menu and Search buttons, and show its links plus the plain Search link. The runner checks smooth scrolling with reduced motion off and its absence with reduced motion on; 18px and 17px body text; that nothing requests the 800 weight; the compact footer at 720 pixels and below; and the 62-character Projects introduction above 640 pixels. Contact form styles are checked with synthetic Fluent Forms and Noptin markup and plugin-like CSS, including a later per-form rule, from a must-use plugin the fixture writes. The Contact page must show the 2.0.18 values for borders, the error color, submit, hover and focus. A different page with ID 9 and a third page with the same forms must keep the plugin styles.

Since 2.1.0 the fixture's primary menu has 23 items with submenus, like the live menu before 2.1.0, and the fixture writes a must-use plugin that reads two cookies through the real theme-mod filters: `proof_fixture_menu=flat` selects a five-link flat menu (Writing, Books & Frameworks, Projects, About, Work With Jim) and `proof_fixture_hide_front_nav` saves nothing but makes `proof_identity_hide_front_nav` read as true. The nested menu must use the Menu button at 1365, 1024, 768, 430, 390 and 360 pixels. The flat menu must be inline at 1365 and 1024 pixels: five links and the Search button on one line and one baseline, to the right of the site title, inside the masthead, with no Menu button. At 768 it may be either, since that depends on whether it fits; at 640 pixels and below it must use the Menu button. Every case is checked for horizontal overflow. At 1365 and 1024 the inline row is checked for keyboard order from the site title through the links to Search, the search panel's placement and field focus, Escape returning focus to Search, rapid Escape, Tab through and out of the panel, click-away, unrelated Escape, and resizing to 700 pixels and back, with focus moving from a hidden link to the Menu button. Current-page marking is checked with both menus, with and without JavaScript. The no-JavaScript and blocked-script checks run for both menus. The homepage must show the masthead above the identity hub by default and hide it, with the hub's own top spacing, when the setting reads as true. The Work's Browse all writing section must follow Start Here, precede the problem routes, use their card grid, and list the fixture's categories with counts in order, without Projects or the empty category.

Since 2.2.0 the fixture saves the hero's See What I Build and Read What I Write buttons and four synthetic project cards: a web application with a card URL, a source URL and a description longer than 25 words; a browser game whose only URL is on github.com; a card without URLs; and a WordPress plugin with a saved link label and a source URL. At 1365, 768, 430, 390 and 360 pixels, and at the breakpoints 881, 880, 641 and 640, the homepage's two hero buttons must have identical computed styles and equal widths, side by side above 640 pixels and stacked full width at 640 and below. Build / Write must follow the hero and precede Start Here, with two equal columns at least 400 pixels wide above 880 pixels and stacked columns, building first, at 880 and below, and nothing may overflow. It must show the first three cards, with the trimmed description and their link labels and accessible names ("Visit site" and "Source", "Source" alone for the github.com-only card, and no row for the card without URLs), the three newest posts, and All projects and All writing. The homepage Open to Work section must keep the computed styles and link layout captured from 2.1.0 in `seo-integration/open-to-work-2.1.0.json`. Projects must show all four cards with plain titles, their link rows (the fourth with its saved "Plugin page" label), full descriptions, and Open to Work with its copy and three links between the cards and Project Notes. Both pages are also checked without JavaScript at 1365 and 390. Two more cookies empty the columns at 1365 and 390: `proof_fixture_no_projects` disables every card, so Latest Writing spans the section; `proof_fixture_no_posts` empties the homepage's post queries, so What I'm Building does; with both, the section is omitted and Start Here follows the hero.

Since 2.3.0 the browser runner loads every page type that uses the shared item (the homepage, The Work, Projects, the Articles archive, a 404 page, a search without results, and the middle Recovery Standards post) at 1365 and 390 pixels, with and without JavaScript. Every card and list pattern must carry the shared classes for its variant; there is no "Read more"; each single-destination item has one link, its title, named by the title, with an arrow, and points across the item (corners, center, description) all reach that link; hovering away from the title underlines it; Tab focus rings the whole item in the link blue and underlines the title; and a click away from the title opens the link. These run on the first item of each pattern on the page whose link stays on the disposable site; the suite never follows a link off it. Multi-link items must keep all their links in the link row: the project cards on Projects and in What I'm Building, and the five pillars with their three links each. Every item must have one thin soft top rule and no box, shadow or background; titles must be the text color at 700, one size per variant; descriptions must be the secondary color at 16 pixels; meta small and muted, labels uppercase. Grids must have two columns at 1365 and one at 390, lists one column, and nothing may overflow. The series block must show the older post, the newer post and the archive with its count on the middle post, no Previous on the oldest, no Next on the newest, and nothing on an Articles post.

Since 2.4.0 the fixture saves status lines on cards one and four and a notes tag on three cards: one tag with three published posts, one with only a draft and a scheduled post, and one that does not exist. It also adds an ordinary tag and a résumé page. The browser runner loads Projects, the homepage, the résumé, the Build notes archive and the ordinary tag archive at 1365 and 390 pixels, with and without JavaScript. On every page nothing may overflow, no console error or exception may be logged, and every request must stay on the disposable site. Tabbing from the top of the page must reach every visible link and no hidden one, each with a focus ring, and the new Build notes and All projects links and the résumé's Writing link must show the link-blue ring. Status lines must be plain paragraphs right under their titles, 13 pixels in the muted color, on card one (and card four on Projects) only; Build notes must follow Visit site and Source on card one only, named "Build notes: Fixture Web Application". The résumé header must read Contact, GitHub, Projects and Writing; the Build notes archive must be titled "Build notes: Fixture Web Application", link to Projects and list its three posts, newest first; and the ordinary tag archive must keep its own title and no Projects link.

Screenshots written to `PROOF_BROWSER_OUTPUT` include `home-<width>.png`, `projects-<width>.png`, `article-<width>.png`, `the-work-<width>.png` and `books-<width>.png` for every width (the nested menu), plus `article-nojs-<width>.png`, `article-jsfail-<width>.png`, `article-nojs-flat-<width>.png`, `article-jsfail-flat-<width>.png`, `article-js-<width>.png`, `article-js-menu-open-<width>.png`, `home-hidden-<width>.png` and `contact-forms-<width>.png` at 1365 and 390, `article-nested-<width>.png` and `article-flat-<width>.png` at 1365, 1024, 768 and 390, and `projects-intro-1365.png`, `projects-flat-1365.png` and `home-flat-1365.png`. Since 2.2.0 they also include `build-write-<width>.png` and `projects-open-to-work-<width>.png` for every width, `home-breakpoint-<width>.png` at 881, 880, 641 and 640, and `home-nojs-<width>.png`, `projects-nojs-<width>.png`, `home-no-projects-<width>.png`, `home-no-posts-<width>.png` and `home-no-build-write-<width>.png` at 1365 and 390. Since 2.3.0 they also include `shared-<page>-<width>.png` for home, the-work, projects, category, not-found, search-empty and series at 1365 and 390, and `focus-<page>-<pattern>-<width>.png`, a single item with its keyboard focus ring, for Latest Writing, feed items, route cards and the series Next row. Since 2.4.0 they also include `v240-<page>-<width>-<js|nojs>.png` for projects, home, resume, build-notes and ordinary-tag, `v240-<page>-card-<width>-<js|nojs>.png`, card one on Projects and the homepage, and `v240-focus-<page>-<width>-<js|nojs>.png`, the row holding the Build notes, Writing or All projects link with its keyboard focus ring, on Projects, the homepage, the résumé and the Build notes archive, each at 1365 and 390.

### Optional test inputs and outputs

- `PROOF_TEST_STACK`: Select `current` (default) or `legacy`, which selects a checksum-pinned WordPress and SEO Framework combination.
- `PROOF_TEST_WORDPRESS_ZIP`: Supply the exact ZIP required by the selected test stack instead of downloading it.
- `PROOF_TEST_PLUGIN_CACHE`: Directory with the selected stack's pinned plugin ZIPs.
- `PROOF_TEST_RESULTS`: Directory for saved HTTP test evidence.
- `PROOF_BROWSER_OUTPUT`: Directory for browser results and screenshots.
- `PROOF_TEST_COVERS_DIR`: Optional directory containing verified copies of the four public covers, named `2586.jpg`, `2690.jpg`, `2698.png`, and `2615.webp`. The browser runner reads them as inputs to its disposable attachment fixture. Without this directory, four synthetic covers are generated. Record source URLs and SHA-256 values when using real artwork.
- `PROOF_BROWSER_EXECUTABLE`: Optional installed Chromium/Chrome executable for the browser runner. The reported browser version identifies the actual test runtime.

Only use local, disposable test data in these outputs.

## Scope and interpretation

These checks are useful regression evidence, not a complete production certification. The Playground integration is SQLite-based, so it does not establish native MariaDB/MySQL or the site's production cache/PHP-FPM behavior. The Chromium checks do not replace full screen-reader or WCAG acceptance.

The accepted 2.0.16 test evidence is preserved in [the version-specific verification record](evidence/2.0.16.md). Historical findings and logs belong with that evidence or the [changelog](../CHANGELOG.md), rather than in the public project introduction.

The [2.0.17 candidate verification record](evidence/2.0.17.md) documents the four-book transition, current test results, screenshots, and deployment boundaries.

The [2.0.23 verification record](evidence/2.0.23.md) lists that release's test results and before-and-after screenshots.

The [2.1.0 verification record](evidence/2.1.0.md) does the same for the inline menu, the homepage masthead and The Work's writing index.

The [2.2.0 verification record](evidence/2.2.0.md) does the same for the hero buttons, Build / Write, project card links and Open to Work on Projects.

The [2.3.0 verification record](evidence/2.3.0.md) does the same for the shared item, series navigation and the renamed template parts.

The [2.4.0 verification record](evidence/2.4.0.md) does the same for Open to Work's settings, the résumé's Writing link, project card status lines and Build notes.
