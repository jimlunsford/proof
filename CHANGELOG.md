# Proof version history

## 2.9.4

- Give Free Country a new description in the résumé's Selected Work (`proof_get_resume_selected_work()` in `inc/helpers.php`). The old one described the first version of the game. It opened "A free-to-play browser game for phones, set in an invaded Columbus, Indiana." It opens "A free browser game about war and survival, told in text and pictures. They invaded the country. Take it back, town by town, starting in Columbus, Indiana. In development." The sentences after it, on how the game is planned and built, don't change, and neither do the entry's label, title and links.
- Runtime files changed: `style.css` (the version) and `inc/helpers.php`. None were added or removed, and no CSS or JavaScript changed.
- Update the disposable tests. `tests/identity-copy.php` expects the new description. The HTTP runner checks that the résumé prints it and none of the old opening, and its comparison with Proof 2.7.0 reads that one opening as the new one, only in Free Country's entry, and checks that it did so once, on the résumé. Everything else must still match byte for byte. `tests/evidence/2.9.4.md` records the results.
- Update `README.md`: its version, its link to this version's record, and Free Country's entry in About the Maintainer, whose link now goes to the game's build notes. Update `docs/THEME-MAINTENANCE.md` and `tests/README.md`.
- Merged through [PR #41](https://github.com/jimlunsford/proof/pull/41) on January 2, 2027, and live on JimLunsford.com the same day.

## 2.9.3

- Take the Website Repair and Upkeep section off the Projects page. It broke up the page between Build Activity and Project Notes. Page one now runs from the project cards to Build Activity to Project Notes, or from the cards to Project Notes where Build Activity is off. Later pages never had the section and don't change.
- The section stays on the homepage, after Published Books, with the same text, button, links and styles. Its markup is the same, byte for byte.
- `page-projects.php` no longer calls `template-parts/site/open-to-work.php`, and that file loses the `projects` context, which gave the section its own classes and heading ID there. Only the homepage prints the file now.
- Remove the section's Projects rules from `assets/css/theme.css`. None of their selectors was shared with another part of the site.
- The description of its Customizer section, **Website Repair and Upkeep**, names the homepage only.
- No setting ID, section ID, file name, function name or homepage CSS class is renamed, and no saved value is changed.
- Runtime files changed: `style.css` (the version), `functions.php`, `page-projects.php`, `assets/css/theme.css` and `template-parts/site/open-to-work.php`. None were added or removed, and no JavaScript changed.
- Update the disposable tests. With the section's text saved, the offline, HTTP and browser suites check that Projects prints none of it, that Project Notes follows Build Activity, and that with Build Activity off it follows the cards. The homepage's checks are as strict as before, the saved 2.1.0 measurements among them. The HTTP runner's comparison with Proof 2.7.0 takes the section out of that release's Projects page only where it is byte for byte what 2.7.0 prints, counts it per page, and now also compares Projects page two with the text saved, and all three pages with Build Activity on as well. Everything else must still match byte for byte. `tests/evidence/2.9.3.md` records the results.
- Update `README.md` (its version and its link to this version's record), `docs/THEME-MAINTENANCE.md` and `tests/README.md`.
- Merged through [PR #39](https://github.com/jimlunsford/proof/pull/39) on December 30, 2026, and live on JimLunsford.com the same day.

## 2.9.2

- The section on the homepage and page one of Projects now links to services. Its button is See Services, which opens `https://phoenix233.com/services.html` in the same tab, with the `rel` the footer's Phoenix 2:33 LLC link has. Work With Jim and Contact stay as they are. Both pages print `template-parts/site/open-to-work.php`, so the change is in one place.
- The Customizer section that holds its heading and paragraphs is titled **Website Repair and Upkeep**, and its description names the new button.
- The theme still ships no copy for the section. With no heading saved, it prints nothing.
- The résumé (`page-resume.php`) loses two parts: a line in its header and its closing section. The header's Contact, GitHub, Projects and Writing links stay, and the page ends after Education & Training.
- Remove what only those two parts used: a helper in `inc/helpers.php` and their rules in `assets/css/theme.css`. The section heading rule they shared with the rest of the résumé stays. The general `.proof-button-secondary` style stays too, as page content can use it.
- No setting ID, section ID, file name, function name or CSS class is renamed, and no saved value is changed, so the section keeps its saved text.
- Runtime files changed: `style.css` (the version), `functions.php`, `inc/helpers.php`, `page-resume.php`, `assets/css/theme.css`, `template-parts/site/open-to-work.php`, and comments in `template-parts/home/identity-hub.php` and `template-parts/home/published-books.php`. None were added or removed, and no JavaScript changed.
- Update the disposable tests. The offline, HTTP and browser suites check the button's label, address, `rel` and tab on the homepage and Projects, the Customizer section's title and description, the résumé header's contents and where the résumé ends. The HTTP runner's comparison with Proof 2.7.0 makes exactly these changes to that release's pages, each matched byte for byte or by its SHA-256 hash and counted per page, and now also compares the homepage and Projects with the section saved. Everything else must still match byte for byte. The browser suite still requires every saved 2.1.0 measurement of the section, with nothing allowed to differ. `tests/evidence/2.9.2.md` records the results.
- Update `README.md` (its version and its link to this version's record), `docs/THEME-MAINTENANCE.md` and `tests/README.md`.
- Merged through [PR #37](https://github.com/jimlunsford/proof/pull/37) on December 30, 2026, and live on JimLunsford.com the same day.

## 2.9.1

- Link the About page at its new address. The page on JimLunsford.com moved from `/about-jim-lunsford-discipline/` to `/about/` on December 22, 2026. The site redirects the old address permanently, so no link was broken. The theme now links the new one directly.
- `proof_get_about_url()` in `inc/helpers.php` returns `home_url( '/about/' )`. Everything that reads it follows: the homepage's and The Work's Start Here About defaults, the author block link's default and the About link in the menu printed when no menu is assigned.
- The About Jim Lunsford recovery route, on the 404 page and on a search without results, calls `proof_get_about_url()` instead of holding its own copy of the address (`template-parts/site/recovery-routes.php`), so the address is in one place.
- A saved address still wins over the default, and a menu assigned in WordPress links what it saves. Where one of those holds the old address, it keeps it, and the site's redirect takes readers to the page.
- No setting ID changes, and no saved value is changed.
- Runtime files changed: `style.css` (the version), `inc/helpers.php` and `template-parts/site/recovery-routes.php`. None were added or removed, and no CSS or JavaScript changed.
- Update the disposable tests for the new address. `tests/writing-defaults.php`, the HTTP runner, the browser fixture and the browser suite expect `/about/`, and the HTTP runner now also checks the address of the 404 page's About route. Its comparison with Proof 2.7.0 reads that release's links to exactly the old address as links to the new one, counts them on every page against the number expected, and fails if the candidate prints the old address at all. Everything else must still match byte for byte. `tests/evidence/2.9.1.md` records the results.
- Update `README.md` (its version, the live version and its link to this version's record) and `tests/README.md`.
- Record that 2.9.0 was merged on December 21, 2026, and is live.
- Merged through [PR #35](https://github.com/jimlunsford/proof/pull/35) on December 22, 2026, and live on JimLunsford.com the same day.

## 2.9.0

- Add a footer copyright setting, **Footer copyright line** (`proof_footer_copyright`), in the Customizer section **Proof Theme** (`proof_theme_options`), beside **Footer editorial note**. It is a textarea, empty by default. Proof is a theme anyone can install, so it ships no name and no year in a notice.
- With it empty, which is the default, the footer prints what 2.8.0 printed: `&copy;`, the current year from `wp_date( 'Y' )`, the site name and a period, in `<p class="proof-footer-copyright">`. The page is 2.8.0's byte for byte, so no existing install changes.
- With it set, `template-parts/site/footer-meta.php` prints the setting's text in that same element and class, in place of the year and the site name. `proof_get_footer_copyright()` in `inc/helpers.php` reads it. A value that is only whitespace counts as empty.
- Allow plain text and links only. `proof_sanitize_footer_copyright_input()` runs `wp_kses()` with `a` and its `href`, `target` and `rel`, nothing else, and trims the result; `proof_get_footer_copyright()` applies the same allowed HTML again when the footer prints, so a value that skipped the sanitizer is limited too. The allowed HTML is in `proof_footer_copyright_allowed_html()`.
- Give the Customizer controls an optional description. A setting's entry in `proof_customize_register()` may now carry a `description`, and this one says: "Leave empty to show the current year and the site name. Plain text and links only." No other control has one, so no other control changes.
- Leave the related-sites row (JimLunsford.net, Only Empowerment and Phoenix 2:33 LLC) as it is. It is navigation, not a notice.
- Add a `NOTICE` file at the repository root: `Copyright (C) 2025 Jim Lunsford`, the SPDX identifier `AGPL-3.0-or-later`, and a pointer to `LICENSE`, in the form Bonumark Stream's `NOTICE` has. The license stays the GNU Affero General Public License, version 3 or later. `LICENSE` does not change.
- To set at deploy on JimLunsford.com, under Appearance > Customize > Proof Theme > Footer copyright line: `Copyright © 2023 Jim Lunsford. All rights reserved. A Phoenix 2:33 LLC Project.` Until it is saved, the site's footer is unchanged.
- No setting ID changes, and no saved value is changed.
- Runtime files changed: `style.css` (the version), `functions.php`, `inc/helpers.php` and `template-parts/site/footer-meta.php`. None were added or removed, and no CSS or JavaScript changed. `NOTICE` is new.
- Extend the disposable tests. A new offline suite, `tests/footer-copyright.php`, loads `functions.php` with stubbed WordPress functions and renders the real `footer-meta.php`: the setting's ID, place, default, label and sanitizer; links keep only `href`, `target` and `rel`, other tags are removed and a `javascript:` address is dropped; with the setting empty, or only whitespace, the footer is 2.8.0's HTML byte for byte; and with it set the text replaces the line in the same element and class, with nothing else changed. The HTTP suite now also saves the line in real WordPress, with the real `wp_kses()`, and checks the footer of a page empty, set, linked and removed. `.github/workflows/checks.yml` runs the new suite, and `tests/README.md` and `tests/evidence/2.9.0.md` record it.
- Update `README.md` (its version, the footer setting under What It Does and its link to this version's record) and `docs/THEME-MAINTENANCE.md` (Shared Footer).
- Merged through [PR #34](https://github.com/jimlunsford/proof/pull/34) on December 21, 2026, and live on JimLunsford.com the same day.

## 2.8.0

- Add Build Activity to page one of Projects, after What I Am Building and before Open to Work. It prints from a new template part, `template-parts/projects/build-activity.php`, its code is in a new `inc/build-activity.php`, its styles are in `assets/css/theme.css`, and a small new script, `assets/js/build-activity.js`, loads only with it. It prints nothing until a GitHub username is saved, the token is defined and a fetch has saved data. Then it shows:
  - The heading "Build Activity" and one muted sentence: "Each square is one day since {start date}. Darker means more GitHub contributions that day." When the data was fetched with no start date saved, so the graph is the last 12 months, it says "Each square is one day of the last 12 months. Darker means more GitHub contributions that day." The sentence follows the saved data, not the setting, so it always describes the graph under it, even before the fetch after a change.
  - A graph with a 24 pixel square for each day, 5 pixels apart, from the start date to the last day GitHub returned: a column per week, Sunday to Saturday, Mon, Wed and Fri beside their rows, and each month's short name over the week it starts in. A month whose first week is too close to the last name moves to its next week with room. Each square takes GitHub's own level for the day (`contributionLevel`), in five colors: #ecece7 for none, then #84b9f3, #338ced, #1b64be and #0e3d7e, with a Less and More legend. Every day carries its date and count, never a time, such as "Monday, December 14, 2026: 7 contributions", as text for screen readers. The graph is a region named Contribution Graph, and its summary for screen readers gives the total, how many days had at least one, and the busiest day. With JavaScript, pointing at a day or moving to it shows its text under the graph, outside the graph's scrolling box, so it stays in view on a narrow screen; the graph is one tab stop, the arrow keys move a day up or down and a week left or right, and Home and End go to the first and last day. Without JavaScript each day shows its text as a tooltip and the graph's box is a tab stop, so the keyboard can scroll it. On a narrow screen the graph scrolls sideways inside its own box and the page does not. With JavaScript the box opens on the newest weeks: the script scrolls it to its end on load. Without JavaScript it opens at the first day. At 720 pixels and narrower the readout and the legend start at the box's edge, not in line with the first week, since the day names have scrolled out of view.
  - Beside the graph, or under it on a narrow screen, three counts for the month of the last fetch, each number large with its label under it. "Project Commits in {Month}" counts the commits on the default branches of the public repositories the project cards link as their Source, since the first of the month, by any author, Claude and Codex included. "Project Pull Requests Merged in {Month}" counts the pull requests merged in those repositories since then. "Active Days in {Month}" counts the days of the month, in America/Indianapolis time, that the saved calendar shows with at least one contribution. It is counted from the saved days when the page prints, so it always matches the graph.
  - Recently Shipped: a table with Project, Latest Shipped, Date and Notes columns, column headers and a row header per project, and a row for each card whose Source is a public GitHub repository, in the cards' order. Each row shows that repository's newest merged pull request or published release, whichever is newer, with its title as written on GitHub, its day, such as "Dec 17" (with the year when it is not the fetch's), and the card's Build Notes link when it has one. A repository with neither says "No merged pull request or release yet." Where its four columns fit, it is a table. At 720 pixels and narrower each row stacks: the project, its latest shipped work, the date, then Build Notes, so nothing scrolls sideways. The column headers stay for screen readers, and the table and its parts carry their roles (`table`, `rowgroup`, `row`, `columnheader`, `rowheader` and `cell`), since some browsers drop a table's semantics when its rows stack. Screen readers still read it as a table. A long word breaks rather than widen the table, and the date and Build Notes stay on one line.
  - "Updated" and the day of the fetch, then a Full History on GitHub link to the profile.
  - The days, the month and the Updated date are in America/Indianapolis time (`proof_get_build_activity_timezone()`). Styles reuse the page's: the section rule, the h2, item rules, muted text and link color. No new font, and no JavaScript library.
- Fetch the data from GitHub's GraphQL API on WordPress cron, never on a page load. The hook `proof_build_activity_fetch` is scheduled twice a day while the block can show, first a minute after a page load finds it on, and runs again a minute after each Customizer save. It is taken off the schedule when the block can't show and when the site changes theme. One request asks only for the user's contribution calendar, in spans of at most a year, and, for each public repository a card links as its Source: its name, whether it is private, its default branch's commit count since the first of the month, its 20 most recently updated merged pull requests, its 10 newest releases, and a count of its pull requests merged this month. A repository GitHub reports as private, or doesn't return, is dropped before anything is saved, so no private repository's name or title is saved or shown. The data is saved in the option `proof_build_activity` and the last fetch's outcome in `proof_build_activity_status`, and neither is autoloaded. The saved data notes whether the graph starts at the saved start date or covers the last 12 months. A page load only reads the saved copy.
- Read the token from a constant, `PROOF_GITHUB_TOKEN`, defined in `wp-config.php`: a fine-grained GitHub token with read-only access to public repositories. It is never saved in the database, printed, logged or sent to the browser. It goes only to `api.github.com`, in the request's Authorization header, with redirects off. A failed fetch keeps the last good data and its date, saves the failure's code as the outcome, and logs one line saying why, with the token replaced should a message ever quote it. With no username, no token or no saved data, the block prints nothing, its script is not loaded, and nothing errors.
- Add the Customizer section **Projects Page: Build Activity**, right after the cards' section, with two settings: **GitHub Username** (`proof_build_activity_username`, saved through `proof_sanitize_github_username_input()`) and **Start Date** (`proof_build_activity_start_date`, saved through `proof_sanitize_date_input()`). Both are empty by default, so Build Activity is off on any site that hasn't saved a username. An empty start date shows the last 12 months. A start date more than five years back shows five years, and one after today shows today.
- Make the homepage's Start Here defaults (`proof_get_identity_destination_defaults()`, which also supplies the Customizer defaults) what JimLunsford.com shows since December 18, 2026: Why I Build This Way, Core Frameworks and About Jim Lunsford, with the site's titles and descriptions. The `the_work` slot now holds Why I Build This Way, "Why I build web apps, browser games, and publishing software, and the reason behind each project.", and links the post while it is published, and the home page without it. Core Frameworks' description is now "The PERIOD Code, How to Rebuild Yourself, The Discipline Loop, and Pure Execution Mode, four systems for values, rebuilding, reinforcement, and execution." and About's title is "About Jim Lunsford". The other slots, Microblog, Articles, Projects, Law Enforcement & Corrections, Books and Contact, keep their titles and descriptions but have no default URL, so they stay hidden until one is saved, and a reset can't bring back the cards the site retired.
- Make the Projects page's Start Here default (`proof_get_projects_start_here_url()`, `proof_projects_start_here_url`) Why I Build This Way's address, as the site saves it, instead of the About page. Without the post it links the home page.
- Make the Bonumark Stream card's default description the site's: "A microblog and short-form publishing platform for people who want their posts, photos, and notes on a site they control, not trapped inside social networks." It said "publishing system" before. The hidden Bonumark card (`bonumark`, title "Bonumark", off by default) gets the same description, in its helper and its Customizer default, since its old one said "publishing system" too. Its title and its hidden state don't change. No default in the theme says "publishing system" now.
- A saved value still wins over every default above. No setting ID changes, and no saved value is changed.
- To set at deploy on JimLunsford.com, once `PROOF_GITHUB_TOKEN` is in its `wp-config.php`: under Projects Page: Build Activity, GitHub Username `jimlunsford` and Start Date `2026-08-02`. They are the site's values, not theme defaults.
- Runtime files added: `inc/build-activity.php`, `template-parts/projects/build-activity.php` and `assets/js/build-activity.js`. Changed: `style.css` (the version), `functions.php` (loads `inc/build-activity.php`, registers the new section, and the Start Here default), `inc/helpers.php`, `page-projects.php` and `assets/css/theme.css`.
- Record that 2.7.0 was merged on December 11, 2026, and is live.
- Extend the disposable tests. A new offline suite, `tests/build-activity.php`, loads `functions.php` with stubbed WordPress functions and a stand-in for GitHub that answers with fixture responses in `tests/build-activity/`: one with a private repository in it, one where GitHub returns no such repository, and one with errors. It checks the Customizer section, settings, sanitizers and controls; that the block is off, enqueues nothing and asks GitHub nothing with nothing saved, without the token, without a username and without data; which `PROOF_GITHUB_TOKEN` values count, each in a child process; the one request, its headers, and that its query and variables ask only for the calendar and the cards' repositories, in the cards' order; that what is saved is only what the block shows, the private repository dropped with everything in it, neither option autoloaded and neither holding the token; the block's markup, every heading and label in title case, the counts and their labels, Active Days counting only the month's days with a contribution, Recently Shipped's rows in the cards' order and after the cards are reordered, and its table roles; both sentences, from a start date and for the last 12 months, and that the sentence follows the saved data, not a newer setting; the month at the boundary, a minute before and after midnight on December 1 in America/Indianapolis; that a failed fetch keeps the old data and its date and logs one line without the token, the private repository or GitHub's messages; that unreadable data, or data for another username, prints nothing; the days for an empty, a mid-week and a long start date; the schedule; and the block's place on Projects page one. The existing suites check the new defaults: `tests/writing-defaults.php` the Start Here destinations and the Projects Start Here address, with and without Why I Build This Way's post, `tests/homepage-books.php` the Start Here destinations, `tests/law-enforcement-category.php` that its destination is hidden with nothing saved and shows in its place with its URL saved, `tests/project-card-order.php` the Bonumark Stream card, `tests/title-case-labels.php` Build Activity's labels and its Customizer labels, and `tests/default-wording.php`, which now also looks for "publishing system", that no default says it, the hidden Bonumark card's included, which `tests/writing-defaults.php` also checks. HTTP checks now compare pages with Proof 2.7.0, extracted from `1282ca9`, saved with 2.8.0's new defaults, and cut only the Build Activity section and its script from the candidate's page before comparing them byte for byte. A new fixture checks Build Activity in real WordPress: the Customizer section and a real Customizer save, the block off without the token and without data, one fetch through the cron hook against a stand-in for GitHub, what is saved, that the pages make no request, the section's place and markup, Active Days from the saved days, a failed fetch, a fetch with no start date and its 12-month sentence, and the token removed. Browser checks load Projects with the fixture's saved data at 1440, 390 and 320 pixels, with and without JavaScript: placement, styles, squares, labels, counts, the table, hover and keyboard, screen reader text, the graph opening on its newest weeks with JavaScript and at its start without, Recently Shipped's rows stacked at 390 and 320, the table the same for screen readers at every width, and nothing scrolling sideways but the graph's box.
- Merged through [PR #32](https://github.com/jimlunsford/proof/pull/32) on December 18, 2026, and live on JimLunsford.com the same day.

## 2.7.0

- List AI & Tech first in The Work's Browse All Writing. A new helper, `proof_get_writing_lead_category_slug()`, names the lead category by slug, `ai-tech`, and `proof_get_writing_categories()` sorts it ahead of the rest; the others keep 2.6.0's order, most published posts first, then by name, then by term ID. The lead is matched by slug, not by name or ID, so renaming the category keeps it first and a category under another slug is ordered by its count. Like every category, it is listed only once it has a published post, so an empty AI & Tech is still left out. On JimLunsford.com, AI & Tech, with 12 posts, moves from sixth to first.
- Make every default 2.7.0 touches the copy JimLunsford.com saves, word for word, so a setting left at its default shows the site's own text. Each is changed in its helper in `inc/helpers.php` and in its Customizer setting in `functions.php`:
  - The homepage identity line (`proof_get_identity_line()`, `proof_identity_line`) is now empty, so the hero prints no identity line unless one is saved.
  - The short bio (`proof_get_identity_bio()`, `proof_identity_bio`) is now the whole hero paragraph: "I build and maintain web applications, browser games, and publishing software, using AI workflows I built for coding and publishing. I write about AI and technology, and I've published books on discipline and recovery. I build on my own time because I love the work. If something I've built or written helps you, it did its job."
  - The Work's header (`proof_get_the_work_description()`, `proof_the_work_description`) is now "A guide to my writing: AI and technology now, plus the back catalog on discipline and recovery and the frameworks that came out of it."
  - The Five Pillars introduction (`proof_get_pillars_intro()`, `proof_pillars_intro`) now begins "The core ideas in my discipline and recovery writing:"; the rest is unchanged.
  - The Projects page header (`proof_get_projects_description()`, `proof_projects_description`) is now "The web apps, browser games, and publishing software I build and maintain, plus the build notes behind them."
  - The footer note (`proof_get_editorial_note()`, `proof_editorial_note`) is now "This site holds my writing on AI and technology, a back catalog on discipline and recovery, and the projects I build. It is personal and educational, not medical or clinical care."
- Make The Work's Start Here cards (`proof_get_start_here_card_defaults()`, which also supplies their Customizer defaults) the four cards the site shows, in its order: "How I Actually Build Software With AI" (`/how-i-actually-build-software-with-ai/`), "Core Frameworks" (`/core-frameworks/`), "Start Here: Raise Your Standards" (`/start-here-raise-your-standards/`) and "About Jim Lunsford" (`/about-jim-lunsford-discipline/`), each with the description the site saves. The card keys are setting identities and keep their order, so `primary` now holds How I Actually Build Software With AI, `about` Core Frameworks, `optional_1` Start Here: Raise Your Standards and `optional_2` About Jim Lunsford. A post's card links its permalink when the post is published, and the home page otherwise, as before. The cards' Customizer controls take their names from the default titles, so they now read "Core Frameworks title" and so on.
- Change two homepage Start Here destination descriptions (`proof_get_identity_destination_defaults()`, which also supplies the Customizer defaults). Articles' is now the Articles category's description: "Longform writing on discipline, resilience, recovery, and growth for those committed to building strength, clarity, and lasting change." Projects' is now the Projects page header above. Their titles and addresses are unchanged.
- Ship no copy for Open to Work. `proof_get_open_to_work_defaults()` now returns an empty heading and two empty paragraphs, which are also the Customizer defaults, and `template-parts/site/open-to-work.php` prints nothing unless a heading is saved: with nothing saved, the homepage and Projects have no Open to Work section and no empty heading. A blank heading no longer falls back to "Open to Work". Saved copy prints exactly as before, with the same markup, links, classes and IDs, so a site that saved its heading and paragraphs keeps its section unchanged. The Customizer section's description says the section shows only when the heading is filled in. The theme's files no longer hold the old default paragraphs; the README now describes the section as optional.
- A saved value still wins over every default above and is printed as saved. No setting ID changes, and no saved value is changed.
- Runtime files changed: `style.css` (the version), `inc/helpers.php`, `functions.php` and `template-parts/site/open-to-work.php`. None were added or removed, and no CSS or JavaScript changed.
- Record that 2.6.0 was merged on December 11, 2026, and is live.
- Extend the disposable tests. A new offline suite, `tests/writing-defaults.php`, checks the four header, introduction and note defaults, the same in the helpers and the Customizer and written once in each file; the four Start Here cards, their addresses with and without their posts, their Customizer settings and control labels, and that saved cards still win; the Articles and Projects destinations; and Browse All Writing's order with the live site's categories and counts, in any query order, without AI & Tech, with ties, and with AI & Tech under another slug. Run against 2.6.0's files, it fails 50 of its 63 checks, each one a 2.7.0 change. A second new offline suite, `tests/default-wording.php`, reads every built-in default, from every Customizer setting, every `proof_get_*_defaults()` list and every literal default in the theme's PHP, and fails if one holds a retired phrase or one of the phrases Open to Work's defaults held before 2.7.0; it keeps its phrase list in the file, the Open to Work phrases only as SHA-256 hashes. Run against 2.6.0's files, it fails on Open to Work's two default paragraphs and the old Articles destination description, in the helpers and the Customizer. `tests/identity-copy.php` checks the new identity line and bio, `tests/project-cards.php` checks that Open to Work prints nothing with nothing saved and prints saved copy as 2.6.0 did, and both use neutral fixture copy. HTTP checks compare pages with Proof 2.6.0, extracted from `6b4f2a3`, saved with 2.7.0's new defaults, and make only 2.7.0's changes before comparing them byte for byte: the homepage and Projects lose 2.6.0's default Open to Work section, identified by a hash of its text, and, with an AI & Tech category saved, The Work moves AI & Tech's card first. Every other page compared is the same bytes. A new fixture checks the lead category in real WordPress: left out while empty or with only a draft, first with one published post, ordered by count under another slug, and gone when removed. Browser checks save neutral Open to Work copy and check the hero shows the whole bio and no identity line.
- Merged through [PR #31](https://github.com/jimlunsford/proof/pull/31) on December 11, 2026, and live on JimLunsford.com.

## 2.6.0

- Reword the résumé. Its headline (`proof_get_resume_headline()`) was "Web Applications | Product Development | Publishing Systems | Technical Operations" and is now "Web Applications | Product Development | Publishing Software | Technical Operations". The summary's first two sentences (`proof_get_resume_summary()`) were "I build and maintain web applications, publishing systems, and WordPress software. My work includes original products, custom themes, and the modernization of legacy applications." and are now "I build and maintain web applications, browser games, and publishing software. My work includes original products, custom themes, and the modernization of a legacy PHP game."; the rest of the summary is unchanged. In `page-resume.php`, the Selected Work introduction was "I manage projects from initial requirements through production use. These examples show the applications and publishing systems I direct, test, release, and maintain." and is now "I manage projects from initial requirements through production use. These examples show the applications, games, and publishing software I direct, test, release, and maintain.", and the Opportunities line was "I am interested in roles involving web applications, WordPress and publishing systems, product implementation, QA and testing, technical support, documentation, or technical operations." and is now "I am interested in roles involving web applications, WordPress and publishing software, product implementation, QA and testing, technical support, documentation, or technical operations.".
- Add Free Country to the résumé's Selected Work (`proof_get_resume_selected_work()`), first, labeled "Browser Game", with the description "A free-to-play browser game for phones, set in an invaded Columbus, Indiana. I planned it in a design document and build plan, then directed it phase by phase: each phase goes through reviewed pull requests, is deployed to a dev server, and is played through before the next one starts. The code is public on GitHub. Project technologies: PHP, MariaDB." and the links "Source Code" (`https://github.com/jimlunsford/freecountry`) and "Project Website" (`https://freecountrygame.com/`), printed as every entry is. The entries now run Free Country, Bonumark Stream, Legend of the Green Dragon: Resurrection, Only Empowerment and Proof: Legend of the Green Dragon: Resurrection moves ahead of Only Empowerment. The other four entries' labels, text and links are unchanged.
- Change Open to Work's default first paragraph (`proof_get_open_to_work_defaults()`, which also supplies the Customizer default): "publishing systems" became "publishing software", and nothing else in it changed. It shows on the homepage and on page one of Projects. A first paragraph saved under **Appearance > Customize > Open to Work** still prints as saved, including one saved with the old default.
- Add a YouTube slot to the homepage's Follow list, right after LinkedIn: the key `youtube` in `proof_get_identity_social_defaults()`, with the settings `proof_identity_social_youtube_label` (default "YouTube") and `proof_identity_social_youtube_url` (default `https://www.youtube.com/@jimlunsford`), saved through `proof_sanitize_text_input()` and `proof_sanitize_url_input()` and printed like every other slot: it shows when both are filled in, and a blank label or URL hides it. The Customizer numbers the slots' controls in order, so YouTube's are "Link 5 label" and "Link 5 URL", and Contact's and Facebook's are now Links 6 and 7. No setting ID or saved value changes.
- Change LinkedIn's default Follow URL from `https://linkedin.com/in/jim-lunsford-63421a6` to `https://www.linkedin.com/in/lunsfordjim/`. A saved URL still wins.
- Change three defaults, each in its helper in `inc/helpers.php` and in its Customizer setting in `functions.php`. The homepage identity line (`proof_get_identity_line()`, `proof_identity_line`) was "I build tools, write when something is worth saying, and share work from a life I had to rebuild." and is now "I build and maintain web applications, browser games, and publishing software, using AI workflows I built for coding and publishing. I write about AI and technology, and I've published books on discipline and recovery.". The short bio (`proof_get_identity_bio()`, `proof_identity_bio`) was "My work comes from recovery, discipline, ownership, fatherhood, fitness, night shifts, software projects, and the daily choice to keep becoming the man I said I was going to be." and is now "I build on my own time because I love the work. If something I've built or written helps you, it did its job.". The author block's text on posts (`proof_get_author_block_text()`, `proof_author_block_text`) was "Jim Lunsford builds tools, writes when something matters, keeps his standards, and shares lessons from recovery, law enforcement, corrections, fitness, and real life." and is now "Jim Lunsford builds and maintains web applications, browser games, and publishing software, using AI workflows he built for coding and publishing. He writes about AI and technology, and has published books on discipline and recovery.". A saved value still wins and is printed as saved.
- Runtime files changed: `style.css` (the version), `inc/helpers.php`, `functions.php` and `page-resume.php`. None were added or removed, and no CSS or JavaScript changed.
- Record that 2.5.2 was merged on December 7, 2026, and is live.
- Extend the disposable tests. A new offline suite, `tests/identity-copy.php`, checks the résumé's four reworded passages; Selected Work's order, Free Country's entry, which `page-resume.php` must print as it prints Bonumark Stream's, and the other four entries against 2.5.2's; Follow's seven slots, YouTube's and LinkedIn's defaults, saved, blank and hidden links, and every slot's Customizer settings and controls in order; the three defaults, the same in the helpers and the Customizer, with saved values winning; and that no runtime file still holds the copy 2.6.0 replaces. Run against 2.5.2's files, it fails 46 of its checks, each one a 2.6.0 change, and passes the rest. `tests/project-cards.php` checks the new Open to Work default, and that a first paragraph saved with 2.5.2's default still prints as saved. HTTP checks compare pages with Proof 2.5.2, extracted from `634b072`, instead of 2.5.1, and make only 2.6.0's changes to 2.5.2's pages before comparing them byte for byte: the homepage takes the new identity line, short bio, Open to Work paragraph, LinkedIn address and YouTube link; Projects its Open to Work paragraph; the résumé its four passages and Selected Work, with Free Country's entry built from Bonumark Stream's; and each post its author block. Every other page compared, the tag, date, author and category archives and the searches among them, is the same bytes. A new fixture checks every Follow slot's settings and controls in real WordPress and saves a YouTube URL and label, an empty URL, and neither through the Customizer, and the homepage's Follow list is read in each state. Browser checks load the homepage and the résumé at 1365 and 390 pixels, with and without JavaScript: Follow's YouTube link after LinkedIn, styled and sized as LinkedIn's; the hero's identity line and short bio; and Free Country's résumé entry, styled and laid out as Bonumark Stream's.
- Merged through [PR #30](https://github.com/jimlunsford/proof/pull/30) on December 11, 2026, and live on JimLunsford.com.

## 2.5.2

- Hide the category label on tag archives. `template-parts/archive/post-feed.php` prints a post's primary category above its title (`<p class="proof-kicker proof-kicker-linked proof-item-label">`) unless the `proof_show_feed_category` query var is false. `category.php`, `page-projects.php` and `template-parts/work/recent-published.php` set it to false and clear it afterward, but `archive.php` never did, so every tag archive labeled every card, and every Build Notes archive, such as `/tag/free-country/` and `/tag/bonumark-stream/`, showed "Projects" above every post. `archive.php` now sets the query var to false when `is_tag()`, right after `get_header()`, and clears it with `null` at the end, before `get_footer()`, as `category.php` does. It is cleared after the loop whether or not the tag has posts, so a list rendered later on the page shows its labels again.
- Date and author archives keep the label, because their posts mix categories. Both new lines are in `archive.php`'s existing PHP blocks and print nothing, so a date or author archive is 2.5.1's page byte for byte. Category archives, Projects, The Work and search results are unchanged; search results keep their labels.
- No CSS changed. Without its label a tag archive's card is a category archive's card, byte for byte: the title is the card's first line, 1rem below its top rule, with the same gaps to the meta and the excerpt, at 1365 and 390 pixels, with and without JavaScript.
- Runtime files changed: `style.css` (the version) and `archive.php`. None were added or removed, and no CSS or JavaScript changed.
- Record that 2.5.1 was merged on December 7, 2026.
- Extend the disposable tests. A new offline suite, `tests/archive-feed-labels.php`, renders `archive.php`, `post-feed.php`, `category.php` and `search.php` with stubbed WordPress functions: Build Notes and ordinary tag archives print no label, with the query var false for every card and cleared after the loop, also without posts; date and author archives label every post and never set it; a tag archive's cards are a category archive's, and a date archive's without their label lines, byte for byte; search results keep their labels; a card rendered after a tag archive prints its label again; and `archive.php` without its two new lines is 2.5.1's. HTTP checks now compare pages with Proof 2.5.1, extracted from `12cdf14`, instead of 2.5.0, and remove only the labels from 2.5.1's tag archive cards: with four cards saved, the Build Notes archive loses its three "Notes" labels and the ordinary tag archive its one, the empty notes tag's archive has none to lose, and every other page is the same bytes. A new fixture adds three posts in three categories on one day, by one author, with one tag, and the day, author, tag, category and search pages are compared too; in real WordPress the fixture renders `archive.php` for a Build Notes tag, an ordinary tag, the day and the author, and reads the query var for each card, when `get_footer()` runs and after the template. Browser checks compare the Build Notes and ordinary tag archives' cards with two category archives' at 1365 and 390 pixels, with and without JavaScript, put 2.5.1's label back in the page to measure the space it took, and check that a year archive labels every card.
- Merged through [PR #29](https://github.com/jimlunsford/proof/pull/29) on December 7, 2026, and live on JimLunsford.com.

## 2.5.1

- Title-case every visitor-facing label: link and button labels, card links, kickers, section and archive headings, navigation labels, headings only screen readers get, and the accessible names built from a label, such as "Build Notes: {card title}" and "Visit Site: {card title}". The rule is the one the site's own headings follow ("What It Had To Be", "Work With Jim", "Read What I Write"): every word is capitalized, including "To" before a verb, except a, an, the, and, but, or, nor and the short prepositions at, by, for, in, of, on, to and as, unless one is the first or last word. Proper names and product names keep their casing. Headings are title-cased even when written as short sentences, such as The Work's Start Here heading. Sentences and messages, descriptions, form placeholders and Customizer admin text are unchanged, except admin text that quotes a visitor label. Function, class, setting, ID and slug names are unchanged.
- A label saved in the Customizer still wins over its default, and no saved setting is changed: a saved default, or a card link label saved in sentence case, still shows as saved until it is edited under **Appearance > Customize**. The settings whose defaults changed are `proof_identity_primary_button_label`, `proof_start_here_heading`, `proof_problem_routing_heading`, `proof_problem_route_{relapse,empty,trust,identity,dependency,discipline}_title` and `proof_author_block_link_label`. The problem routes' Customizer controls take their names from those defaults, so they now read "Relapse and Instability title", "Relapse and Instability description" and so on.
- Every label changed, by file and line. The lines are the same in 2.5.0.

  | File and line | Before | After | Where it shows |
  | --- | --- | --- | --- |
  | `archive.php:18` | All projects | All Projects | Link under a Build Notes archive's title |
  | `archive.php:24` | Archived posts | Archived Posts | Screen-reader heading over an archive's posts |
  | `archive.php:35`, `home.php:28`, `index.php:28`, `search.php:43` | Posts pagination (WordPress's default) | Posts Pagination | Name and screen-reader heading of the posts pagination |
  | `category.php:58` | Posts pagination | Posts Pagination | Name of a category archive's pagination |
  | `header.php:28` | Skip to content | Skip to Content | Skip link on every page |
  | `home.php:11` | Latest writing | Latest Writing | Kicker on the posts page |
  | `home.php:12` | The latest published work | The Latest Published Work | Title of the posts page |
  | `home.php:17` | Published posts | Published Posts | Screen-reader heading on the posts page |
  | `index.php:17` | Recent posts | Recent Posts | Screen-reader heading in the fallback template |
  | `page.php:25` | Page sections | Page Sections | Name of the page links on a page split into pages |
  | `page-projects.php:32` | Start here | Start Here | Link in the Projects header |
  | `page-projects.php:86` | Project articles pagination | Project Articles Pagination | Name of Project Notes' pagination on Projects |
  | `page-the-work.php:29` | Start here | Start Here | Link in The Work's header |
  | `page-the-work.php:40` | Page sections | Page Sections | Name of The Work's page links |
  | `search.php:32` | Search results | Search Results | Screen-reader heading over the results (the page title already read Search Results) |
  | `searchform.php:13` | Search for: | Search For: | The search field's label, for screen readers |
  | `single.php:28` | Post pages | Post Pages | Name of the page links in a post split into pages |
  | `single.php:43` | Post context | Post Context | Name of the author rail beside a post |
  | `templates/template-topic-hub.php:16` | Topic hub | Topic Hub | Kicker on a Topic Hub page |
  | `templates/template-topic-hub.php:28` | Page sections | Page Sections | Name of a Topic Hub page's page links |
  | `templates/template-topic-hub.php:38` | Start here path | Start Here Path | Kicker over Core Reading |
  | `templates/template-topic-hub.php:39` | Core reading | Core Reading | Heading of a Topic Hub page's reading list |
  | `template-parts/archive/archive-intro.php:28` | Start here | Start Here | Link in a category archive's header, such as Discipline Dispatch's |
  | `template-parts/home/build-write.php:52` | All projects | All Projects | Homepage, under What I’m Building |
  | `template-parts/home/latest-writing.php:55` | All writing | All Writing | Homepage, under Latest Writing |
  | `template-parts/home/identity-hub.php:50` | Primary links | Primary Links | Name of the hero's two buttons |
  | `template-parts/home/identity-hub.php:68` | Homepage destination links | Homepage Destination Links | Name of the homepage's Start Here destinations when they have no heading |
  | `template-parts/home/identity-hub.php:93` | Life and work images | Life and Work Images | Name of the homepage's image strip |
  | `template-parts/home/identity-hub.php:104` | Follow links | Follow Links | Name of Follow when it has no heading |
  | `template-parts/post/meta-rail.php:13` | Post metadata | Post Metadata | Name of a post's metadata rail |
  | `template-parts/post/meta-rail.php:21` | Reading time | Reading Time | Metadata label, wide screens |
  | `template-parts/post/meta-rail.php:44` | Reading time: | Reading Time: | Metadata label, narrow screens |
  | `template-parts/post/series-nav.php:36` | All {series} posts ({count}) | All {series} Posts ({count}) | The series block's link to the series archive |
  | `template-parts/post/series-nav.php:51` | {series} series | {series} Series | Name of the series block |
  | `template-parts/site/footer-meta.php:13` | Footer menu | Footer Menu | Name of the footer menu |
  | `template-parts/site/nav-primary.php:10` | Primary menu | Primary Menu | Name of the main menu |
  | `template-parts/work/browse-all.php:18` | Browse all writing | Browse All Writing | Heading on The Work |
  | `inc/helpers.php:353` | Visit site | Visit Site | A card's link when no link label is saved, named "Visit Site: {card title}" |
  | `inc/helpers.php:372` | Build notes | Build Notes | A card's Build Notes link |
  | `inc/helpers.php:484` | Build notes | Build Notes | A Build Notes archive's title, "Build Notes: {card title}", which also names the card's link |
  | `inc/helpers.php:642`, `functions.php:515` | Visit the microblog | Visit the Microblog | Default for the hero's first button |
  | `inc/helpers.php:1123`, `functions.php:645` | New here? Start here. | New Here? Start Here. | Default heading of The Work's Start Here section |
  | `inc/helpers.php:1294`, `functions.php:666` | Start with the Problem You Are Facing | Start With the Problem You Are Facing | Default heading of The Work's problem routes |
  | `inc/helpers.php:1306` | Relapse and instability | Relapse and Instability | Default problem route title, The Work |
  | `inc/helpers.php:1311` | Empty early recovery | Empty Early Recovery | Default problem route title, The Work |
  | `inc/helpers.php:1316` | Broken self-trust | Broken Self-Trust | Default problem route title, The Work |
  | `inc/helpers.php:1321` | Identity collapse | Identity Collapse | Default problem route title, The Work |
  | `inc/helpers.php:1326` | Recovery without dependency | Recovery Without Dependency | Default problem route title, The Work |
  | `inc/helpers.php:1331` | Need more structure and discipline | Need More Structure and Discipline | Default problem route title, The Work |
  | `inc/helpers.php:1877`, `functions.php:694` | Read the full about page | Read the Full About Page | Default link in the author block beside posts |
  | `inc/helpers.php:1977` | Publishing platform | Publishing Platform | Résumé, Selected Work |
  | `inc/helpers.php:1986` | Web application | Web Application | Résumé, Selected Work |
  | `inc/helpers.php:1995` | Legacy modernization | Legacy Modernization | Résumé, Selected Work |
  | `inc/helpers.php:2004` | WordPress theme | WordPress Theme | Résumé, Selected Work |
  | `inc/helpers.php:1981`, `1990`, `1999`, `2008` | Source code | Source Code | Résumé, Selected Work links |
  | `inc/helpers.php:1982` | Project website | Project Website | Résumé, Selected Work link |
  | `inc/helpers.php:1991`, `2000` | Live application | Live Application | Résumé, Selected Work links |
  | `inc/helpers.php:2009` | Live website | Live Website | Résumé, Selected Work link |
  | `functions.php:600` | The Work page Start here URL | The Work page Start Here URL | Customizer control, quoting the Start Here link |
  | `functions.php:614` | Projects page Start here URL | Projects page Start Here URL | Customizer control, quoting the Start Here link |
  | `functions.php:1136` | “Visit site” | “Visit Site” | Customizer description of a card's link label |
  | `functions.php:1189` | Card %d build notes tag | Card %d Build Notes tag | Customizer control |
  | `functions.php:1191` | “Build notes” | “Build Notes” | Customizer description of a card's notes tag |

- Remove the "Archive" kicker that `archive.php` printed above the title (line 14 in 2.5.0) on every tag, Build Notes, date and author archive. Category archives (`category.php` and `template-parts/archive/archive-intro.php`) never had one, so now no archive has a kicker. The header keeps its title, its description and, on a Build Notes archive, the All Projects link, and the screen-reader heading over the posts stays, now "Archived Posts". No CSS changed: `archive.php`'s header is the first block of its layout, as a category archive's is, so its title now starts exactly where a category archive's starts, at 1365 and 390 pixels, with the same type and spacing above it. The space below the header is unchanged: its `proof-section-heading` class keeps its 1.4rem bottom margin, which a category archive's header does not have.
- Name WordPress's posts pagination "Posts Pagination". `archive.php`, `home.php`, `index.php` and `search.php` pass it to `the_posts_pagination()` as `screen_reader_text` and `aria_label` instead of leaving WordPress's default, "Posts pagination". It names the pagination and its screen-reader heading on paginated tag, date and author archives, the posts page and search results. Category archives and Projects print their own pagination and already named it.
- Update the doc comments that quote these labels, in `archive.php`, `functions.php`, `inc/helpers.php` and `template-parts/projects/card-links.php`. The entries below quote the labels in their 2.5.1 casing too; the releases they describe printed them in sentence case, such as "Build notes", "Visit site", "All projects", "All writing", "Browse all writing", "All <Series> posts (<count>)", "<Series> series", "Start here" and "Card N build notes tag".
- Record that 2.5.0 was merged on December 6, 2026, and is live.
- Extend the disposable tests. A new offline suite, `tests/title-case-labels.php`, checks every label above in its file and that no runtime file still holds the old one; applies the rule to every label the theme prints (the translated strings in templates, template parts and `inc/`, the fallback menu and the menu button's labels, and the defaults in `inc/helpers.php` and the Customizer); and checks `archive.php`'s header and the pagination labels. The other suites and the HTTP and browser fixtures quote the new labels. HTTP checks render pages with Proof 2.5.0, extracted from `708b1c4`, and with 2.5.1 from the same database, relabel 2.5.0's page and compare the two byte for byte, so nothing differs but the labels and the kicker: after the seed, with four cards saved, after the positions are removed, and on a new set of pages for the other labels (a Topic Hub page, a page and a post in two pages, a series post, the Discipline Dispatch archive, a category archive in two pages, The Work, Projects, the homepage, searches with and without results, and the 404 page). Browser checks compare tag archive headers with category archive headers at 1365 and 390 pixels, with and without JavaScript, and make the deploy's live checks on the fixture site.
- Merged through [PR #28](https://github.com/jimlunsford/proof/pull/28) on December 7, 2026.

## 2.5.0

- Add a fifth project card, key `fifth`, after the other four in `proof_get_project_card_defaults()`. It has the same eight settings as the others (`proof_project_fifth_enabled`, `_title`, `_description`, `_link_label`, `_url`, `_source_url`, `_notes_tag` and `_status`), with the same Customizer controls, labels ("Show Card 5", "Card 5 title" and so on), sanitizers and section, **Projects Page: Cards**. It is hidden by default with every field empty, so it shows nothing anywhere until it is filled in and shown. Then it works like any other card: its status line, its Visit Site and Source links, a Build Notes link when its notes tag has a published post, and its tag archive titled "Build Notes: {card title}" with the All Projects link. The four existing card keys and their saved values are unchanged.
- Add a Position setting to every card: `proof_project_{key}_position`, "Card N position", a select right after "Show Card N" with a blank choice (shown as a dash, no position, the default) and the numbers 1 to 5. A card with a position takes that place in the list, counting every card, shown or hidden. Cards without a position keep card order and fill the places left, and cards with the same position keep card order. `proof_get_project_cards()` returns the cards in this order, through the new `proof_sort_project_cards()`, so the Projects page and What I’m Building, which still shows the first three visible cards, follow it, as does the choice of title for a Build Notes tag that two cards name. With no position saved the order is card order, as before: `bonumark_stream`, `carceris`, `bonumark`, `capsarium`, `fifth`.
- Save the Projects page's writing category slug (`proof_projects_writing_category_slug`, Project Notes) through `proof_sanitize_slug_input()` instead of `sanitize_title()`. The Customizer passes the setting object as a second argument, and `sanitize_title()` returns that argument when the value holds no slug, so saving the field empty stored the object. An empty field now saves as an empty string, and Projects falls back to the `projects` category as before; reading the setting also falls back to `projects` for anything saved that is not a slug. No other `sanitize_callback` names a core function that takes a second parameter: the only core function named directly is `absint()`, and URLs already go through `proof_sanitize_url_input()`, the wrapper around `esc_url_raw()`.
- Update the comments that described the fixed card order. With nothing new saved, the homepage, Projects and Build Notes archives print the same HTML as 2.4.0, byte for byte apart from the theme version in asset URLs.
- Record that 2.4.0 was merged on December 5, 2026, and is live.
- Extend the disposable tests: a new offline suite, `tests/project-card-order.php`, for the fifth slot hidden by default; a filled fifth card's status line, links, Build Notes link and archive title; ordering by position, with ties, unset and hidden cards and every combination of positions for five cards; the homepage's first three; the default order against 2.4.0's code; the Customizer settings and controls; and the slug fix with an empty value and with the setting object as the second argument. HTTP checks render the homepage, Projects and a Build Notes archive with Proof 2.4.0 and with 2.5.0 from the same database and compare them byte for byte; save the new settings and the slug through the real Customizer; and check the fifth card on both pages and its Build Notes archive in six position states. Browser checks load Projects, the homepage and the fifth card's tag archive at 390 and 1365 pixels, with and without JavaScript, with nothing saved and with a filled fifth card at position 1.
- Merged through [PR #27](https://github.com/jimlunsford/proof/pull/27) on December 6, 2026, and live on JimLunsford.com.

## 2.4.0

- Make Open to Work editable in a new **Appearance > Customize > Open to Work** section: its heading (`proof_open_to_work_heading`, default "Open to Work"), first paragraph (`proof_open_to_work_first_paragraph`, default the current text) and second paragraph (`proof_open_to_work_second_paragraph`, default a one-sentence version of the current second paragraph). Each is plain text, sanitized when saved and escaped when printed. A blank paragraph prints nothing, and a blank heading shows "Open to Work". The section's links (View Résumé, Work With Jim, Contact), classes and IDs, and its places on the homepage and on page one of Projects are unchanged. The new default second paragraph no longer offers speaking, training, or recovery or rebuilding conversations.
- Label the résumé header's fourth link "Writing" instead of "The Work". It still leads to The Work.
- Add Build Notes to project cards. Each card has a new `proof_project_{key}_notes_tag` setting, "Card N Build Notes tag", the slug of a post tag, saved through `sanitize_title()`. When that tag exists and has at least one published post, a "Build Notes" link to its archive follows the card URL and the source URL in the card's link row, on Projects and in What I’m Building, with the accessible name "Build Notes: {card title}". A blank tag, a tag that does not exist, and a tag whose posts are all drafts, pending, scheduled, private or trashed add no link.
- Title that tag's archive "Build Notes: {card title}", with an "All Projects" link to Projects below the title. It lists the tag's posts as before, newest first in the shared item style. A tag that more than one card names takes the title of the first of them the Projects page shows, and a card the page hides still titles its tag's archive. Other tag archives, category archives and the browser's document title, which The SEO Framework sets, are unchanged.
- Add a status line to project cards: `proof_project_{key}_status`, "Card N status", plain text printed right under the card title as `<p class="proof-project-card-status">`, on Projects and in What I’m Building. It is small and muted like the shared item's meta, not a heading or a link, and a blank status prints nothing. The homepage's critical CSS carries the same rule.
- The new card settings sit in **Projects Page: Cards**, the status after each card's title and the notes tag after its source URL. All the new settings default to 2.3.0's output except Open to Work's second paragraph, and the existing card markup and classes are unchanged: the status line and the Build Notes link are additions.
- Record that 2.3.0 was merged on December 4, 2026.
- Extend the disposable tests: offline checks of the new settings' defaults, the link order, labels and accessible names, Build Notes for missing, empty and unpublished tags, status lines, Open to Work's defaults, saved copy and blank fields, the résumé label and archive titles; HTTP checks of the settings and their sanitizing, every post status, both card lists, the Build Notes, empty, missing and ordinary tag archives, a category with a notes tag's slug, Open to Work's saved, partial, blank and default copy on both pages, and the résumé header; and browser checks of Projects, the homepage, the résumé, a Build Notes archive and an ordinary tag archive at 390 and 1365 pixels, with and without JavaScript.
- Merged through [PR #26](https://github.com/jimlunsford/proof/pull/26) on December 5, 2026, and live on JimLunsford.com.

## 2.3.0

- Give every place to go and everything to read one shared item in two variants: a card in a grid (`proof-item proof-item--card`) or a row in a single column (`proof-item proof-item--list`). It replaces the route cards (The Work's Browse All Writing and problem routes, the 404 page and searches without results), The Work's start cards and pillar cards, post feed items (category and other archives, search results, Project Notes, The Work's Recent Published Work, Featured Stories and topic hubs), the project cards on Projects, and the homepage's What I’m Building, Start Here and Latest Writing items. Items are set apart by a thin top rule in the soft border color, with no boxes or shadows, so the homepage's Start Here boxes are now rows. Titles use the text color at weight 700, one size per variant, and are never blue. Category labels, dates, reading times and post counts share one small, muted style, with category labels uppercase as before; descriptions and excerpts use the secondary text color at one size. Each page keeps its layout. Book cards, the résumé, the footer, social links and buttons are unchanged.
- A single-destination item (`proof-item--destination`: route cards, start cards, Start Here, feed items and Latest Writing) has one link, its title, which covers the whole item and is marked with an arrow. Hover and focus underline the title, and keyboard focus rings the whole item. The separate "Read more" links are removed, and a feed item's category label is now plain text, so each item's only link is named by its title. On The Work, a start card with a URL shows any links saved in its description as text; its Customizer help text says so.
- A multi-link item (`proof-item--links`: the project cards on Projects and in What I’m Building, and the pillars) has a plain-text title and its links in a row below, in the existing `proof-project-card-links` style. The pillars' bulleted lists are now that row.
- Every element keeps its existing classes and IDs, with the shared classes added beside them. The CSS rules the shared item replaces are removed, as are two rules nothing used (`proof-current-work-card-link`, `proof-follow-along-card-link`). The homepage's critical CSS carries the same shared item rules as `theme.css`, so the homepage does not shift when the stylesheet loads.
- Add previous and next inside a series. On a single post in a series category, a block after the post content and before About This Writing shows "Previous in <Series>" with the older post's title, "Next in <Series>" with the newer post's title, and "All <Series> Posts (<count>)", which links to the category archive. The series is the post's primary category when that is a series, otherwise the first of its categories that is one; a post in no series shows nothing. Previous and Next come from that one category's own published posts, ordered by publish date with the post ID breaking ties, so a post in two series never leads into the other and posts filed only in a child category are not part of it. The oldest post has no Previous and the newest has no Next. The block is a `nav` element named "<Series> Series", in the shared list style. The new Customizer setting `proof_series_categories`, in a new Single Posts: Series section, lists the series by category slug, separated by commas. It defaults to `recovery-standards,discipline-dispatch` and is saved as valid slugs; an empty value turns series navigation off.
- Rename two template parts to match what they show. The homepage's Latest Writing column moves from `template-parts/home/latest-work.php` to `template-parts/home/latest-writing.php`, and The Work's Recent Published Work moves from `template-parts/home/latest-writing.php` to `template-parts/work/recent-published.php`. Function, setting, element ID and class names are unchanged.
- Record that 2.2.0 was merged and deployed on December 4, 2026.
- Extend the disposable tests: a new offline suite that checks the homepage's critical CSS against `theme.css`, the removed rules, each template's shared classes and links, and that every template part a theme file asks for exists; HTTP checks for series navigation (first, middle, last and tied posts, a post in two series, a non-series primary category, a child category, unpublished posts, the setting and its sanitizing, escaping), the renamed parts, and no "Read more" on any page; and browser checks of every page type that uses the shared item at 390 and 1365 pixels, with and without JavaScript: one link per single-destination item, the whole item clickable, hover and keyboard focus, multi-link items keeping their links, layout and overflow, and the series block at both ends of a series.
- Merged through [PR #25](https://github.com/jimlunsford/proof/pull/25) on December 4, 2026.

## 2.2.0

- Give the homepage hero's two buttons equal weight. Both use the filled primary style and share one width: side by side above 640px, each as wide as the longer label (half the column each from 641px to 720px), and stacked full width at 640px and below, as before. Their settings (`proof_identity_primary_button_*`, `proof_identity_secondary_button_*`) are unchanged, and Open to Work keeps its buttons.
- Add Build / Write directly after the hero, before Start Here. "What I’m Building" shows the first three project cards the Projects page shows, in its order: each card's title, its description as plain text trimmed to 25 words, and its links, then "All Projects". "Latest Writing" shows the three newest posts in the existing format (category label, title, excerpt), then "All Writing", which leads to The Work. The columns sit side by side above 880px and stack at 880px and below, building first. A column with nothing to show is left out and the other spans the section; with neither, the section is omitted.
- Remove the separate Latest Writing section lower on the homepage; its list is now Build / Write's right-hand column. Its heading text, `proof-identity-latest-work-title` ID, `proof-identity-latest-work` class and template part are kept; the ID now sits above Start Here instead of after Published Books. `proof_get_identity_latest_work_query()` takes a count, which defaults to 5 as before; the homepage asks for 3. Each post's category label now sits above its title at every width.
- Add a source URL to each project card: `proof_project_{key}_source_url` for the `bonumark_stream`, `carceris`, `bonumark` and `capsarium` cards, sanitized with `esc_url_raw()`, with a Customizer control after the card's URL. Card titles are now plain text. Below the description, a link row shows the card URL, labeled with the card's saved link label, or "Visit Site" when that is empty, then the source URL, labeled "Source". When the card URL is on github.com and there is no source URL, its fallback label is "Source". Links without URLs are left out, so a card without URLs has no link row. Each link's accessible name adds the card title, as in "Source: Example". The card keys and saved values are unchanged. Before, the card URL linked the title and appeared in a link row only when a link label was saved.
- Show Open to Work on page one of Projects, after the project cards and before Project Notes, with the homepage's copy and links (View Résumé, Work With Jim, Contact). Both pages print it from `template-parts/site/open-to-work.php`, which replaces `template-parts/home/opportunities.php`. The homepage section's markup is unchanged.
- Record that 2.0.23 and 2.1.0 were merged and deployed on December 4, 2026.
- Move the GitHub Actions workflow to `actions/checkout@v7`, `actions/setup-node@v7` and `actions/upload-artifact@v7`, which run on Node 24 instead of the retiring Node 20.
- Extend the disposable tests: a new offline suite for card links and the shared Open to Work part; HTTP checks for the new setting, Build / Write markup and empty columns, card link rows and Open to Work on Projects; and browser checks for the hero buttons, Build / Write layout at 390, 1365 and both breakpoints, link labels, Open to Work on both pages, and both pages without JavaScript.
- Merged through [PR #24](https://github.com/jimlunsford/proof/pull/24) and deployed to JimLunsford.com on December 4, 2026.

## 2.1.0

- Show the primary menu inline in the masthead above 640px when the menu has no submenus and its links and a visible Search button fit on one line beside the site title. `navigation.js` lays the row out, measures it before the next paint, and keeps it only if nothing overflows; it measures again when the window is resized and once fonts have loaded. A menu with submenus, or one that does not fit, keeps the Menu button disclosure, and phones (640px and below) always use the Menu button. The inline Search button opens the existing search panel and focuses its field; Escape closes it and returns focus to Search, and a click elsewhere closes it. Without JavaScript the 2.0.23 in-flow menu is unchanged.
- Underline the current page's menu item, which WordPress marks with `current-menu-item` and `aria-current="page"`, in the rule color, in every menu mode.
- Show the masthead on the homepage by default: `proof_identity_hide_front_nav` now defaults to false. Saved values are untouched, and a saved true still hides the masthead with the same spacing as before. Remove CSS that hid parts of the masthead under `proof-front-nav-minimal`; that class is only present when the masthead is not printed, so the rules never matched.
- Retitle the homepage's Latest Work section "Latest Writing". Its element IDs, setting names and post selection are unchanged.
- Add "Browse All Writing" to The Work, between Start Here and the problem routes. It lists every category with published posts except the configured Projects category and any categories beneath it, each with its linked name, post count and description (plain text, trimmed to 28 words like excerpts), most posts first and then by name. It reuses the route cards; a new category appears once it has a published post.
- Extend the disposable tests. The browser fixture's primary menu is now a 23-item menu with submenus, like the live menu, and a cookie selects a five-link flat menu like the planned one. New checks cover header modes at six widths, inline Search and keyboard order, resizing, current-page marking, the no-JavaScript layout for both menus, the homepage header setting, the Latest Writing heading and the writing index.
- Merged through [PR #23](https://github.com/jimlunsford/proof/pull/23) and deployed to JimLunsford.com on December 4, 2026.

## 2.0.23

- Without JavaScript, show the primary menu as a row of links in the masthead's normal flow instead of an open overlay that could cover the title. Hide the Menu and Search buttons, which need JavaScript, and add a plain Search link to the search page (`/?s=`) in their place. If `navigation.js` fails to load, the head script removes the `js` class so readers get the same layout. With JavaScript the menu works as before.
- Mark the inline head script that adds the `js` class with `data-no-optimize="1"` so a returning optimizer leaves it alone.
- Use smooth in-page scrolling only when the reader's system does not ask for reduced motion.
- Set body text in rem: 1.125rem, and 1.0625rem at 640px and below. With the default 16px root it still renders at 18px and 17px.
- Restore the 62-character measure for archive introductions (category archives, topic hubs, Projects and The Work) above 640px, reversing 1.0.61's full-width override. Phones keep full-width containment.
- Replace font weight 800 with 700 throughout, so 700 is the heaviest weight requested. Proof itself loads no web fonts. Where the font in use has a true 800 weight, as in the disposable test browser, that text is now slightly lighter; where only 400, 600 and 700 are available, it looks as before.
- Print the identity hub's critical CSS on the homepage only. Move its compact-footer rules, which other pages relied on at 720px and below, into `theme.css`.
- Return a true 404 for `/the-work/page/N/` (N of 2 or more), as invalid Projects pages do, with no canonical guessing. `/the-work/` is unchanged.
- Give searches without results the 404 page's recovery routes, from a template part both templates share, below the existing search form.
- Key the Contact form styles to a `proof-contact-page-body` class that Proof adds to the page at `/contact-jim-lunsford/`, instead of page ID 9. Contact renders as before, including the 2.0.18 contrast values; forms on other pages are untouched.
- Extend the disposable HTTP and browser tests to cover each change.
- Merged through [PR #22](https://github.com/jimlunsford/proof/pull/22) and deployed to JimLunsford.com on December 4, 2026.

## 2.0.22

- Rename the homepage availability heading to Open to Work, preserving its copy, links, and placement.
- Add Only Empowerment to the shared footer between JimLunsford.net and Phoenix 2:33 LLC.
- Merged through [PR #20](https://github.com/jimlunsford/proof/pull/20) and published to JimLunsford.com on November 29, 2026. Verified active Proof 2.0.22, the public heading, and footer order and destinations on the homepage and résumé. Both pages returned HTTP 200 without preview links.

## 2.0.21

- Add Open to opportunities after Latest Work: two paragraphs, then links to the résumé, Work With Jim, and Contact.
- Rename the homepage social section default to Follow and leave its Contact slot empty by default. Preserve saved Customizer overrides and all other social slots.
- Include the résumé refresh already published through PR #18: updated capabilities and projects, a wider introduction, and the four latest published Projects articles in Proof of Work.
- Bump the theme asset version for the homepage update and previously unversioned résumé changes.
- Merged through [PR #19](https://github.com/jimlunsford/proof/pull/19) and published to JimLunsford.com on November 29, 2026. Verified active Proof 2.0.21, homepage section order and links, and the removal of Contact from Follow.

## 2.0.20

- Restore the established compact-archive presentation on Projects pages 2 and later: show the unnumbered “Projects” H1 and omit the redundant overview link.
- Preserve page one's full introduction and four curated cards. Keep the compact Project Notes listing and pagination on later pages.
- Retain distinct numbered browser-tab titles, per-page canonical/OG/schema identities, the existing post membership, legacy redirects, and out-of-range 404 behavior.
- Align the disposable WordPress integration tests with the category archive display convention.
- Merged through PR #15 and deployed to JimLunsford.com on November 16, 2026. The guarded deployment passed before-and-after Restic recovery checks; live browser acceptance confirmed the established Projects archive presentation and all 28 Project Notes.

## 2.0.19

- Wrap overlong links inside single-post article content without clipping text or changing scrolling in code and preformatted blocks.
- Keep the full Projects portfolio, introduction, and destination links on page one; use numbered headings, an overview link, and the existing Project Notes listing on valid continuation pages.
- Give valid paginated Projects pages distinct browser titles through The SEO Framework's title filter while preserving canonical, Open Graph, WebPage schema, ReadAction, legacy redirects and true out-of-range 404 responses.
- Extend focused browser and disposable WordPress/SEO regressions for narrow articles and pagination boundaries, including the current 28-post Projects listing.
- Merged as PR #14 and deployed November 16, 2026 after an initial guarded rollback and corrected OPcache timestamp handling. The narrow-link fix received an article-specific LiteSpeed UCSS refresh.

## 2.0.18

- Correct Fluent Forms submit button text and hover/focus contrast on Contact, using Proof's established colors.
- Improve Fluent Forms and Noptin email input boundary contrast and visible keyboard focus without changing form markup, validation or submissions.
- Add a targeted 1366/390/320 px browser regression using the actual published form markup and plugin assets, with simulated form responses.
- Production Turnstile, mail delivery, Noptin persistence and optimized guest CSS remain separate deployment acceptance checks.
- The Work 06 book-cover optimization is a separate WordPress media/content operation, not a Proof theme code change.
- Merged as PR #13 and deployed to JimLunsford.com on November 15, 2026; contact contrast checks passed on live guest pages.

## 2.0.17

- Expand Published Books to The PERIOD Code, How to Rebuild Yourself, The Discipline Loop, and The Disciplined Operator, in that order, using the existing card template and responsive styles.
- Preserve the legacy `one` and `two` Customizer identities. Add independently editable `three` and `four` entries between them in display order; saved titles, descriptions, URLs, and covers retain precedence without migration.
- Replace the Start Here Books default description with durable catalog wording, preserving its setting identity and saved overrides.
- Extend focused regression and disposable browser coverage for four entries, compatibility, safe output, covers, links, and responsive layout.
- Merged through PR #12. The production site reports Proof 2.0.17 as of November 15, 2026.

## 2.0.16

- Honor WordPress password access before reading manual excerpts, post bodies, and the custom article deck/source fields. Ordinary public summaries and valid-password access retain their existing presentation.
- Keep nested Gutenberg child blocks aligned with their serialization placeholders during excerpt cleanup. Preserve narrative mentioning newsletters while removing actual subscription forms and the known subscription CTA without executing shortcodes.
- Repair Latest Work's contradictory fixture arrangement and add an older featured Projects exclusion check without changing the five-newest publication rule or weakening existing assertions.
- Include the visible Explore Book label and each book title in accessible link names. Restore focus to a visible menu/search control when Escape closes a disclosure, preserving ordinary Tab and click-away behavior.
- Add offline CI, focused excerpt and browser regressions, and real WordPress/SEO Framework HTTP checks with a historical canonical-failure negative control. Correct test terminology and document the current flat Projects taxonomy boundary and outstanding deployment prerequisites.
- Accepted into `main` and installed on JimLunsford.com on October 20, 2026.

## 2.0.15

- Corrected SEO metadata for the paginated Projects page's six-post secondary query using The SEO Framework 5.2 native filters: self-referencing canonical, Open Graph URL, and schema WebPage URL/ID/ReadAction.
- Return a real HTTP 404 instead of a valid-looking page for Projects pagination beyond the available posts.
- Preserve the Redirection plugin's existing page-one category alias. Map deeper, formerly accessible 12-post category pages to the corresponding six-post Projects page starting at the same article.
- Scoped every new condition to Projects. The curated cards, page design, existing post order, category taxonomy, other archives, and unrelated SEO remain unchanged.

## 2.0.14

- Added Law Enforcement & Corrections to homepage Start Here immediately after Projects, with existing card styling and independent Customizer fields.
- Added published-only Start Here and featured-story treatment for Why I Loved the Work, with no duplicate listing in the paginated feed.
- Used the editable WordPress category description for this category and as a fallback for unconfigured archive descriptions, keeping existing configured text intact.
- Labeled this category Featured Stories and Recent Stories, hiding an empty Recent Stories section until more stories are published. Other category headings, pagination, and queries retain their behavior.
- Corrected the featured-only category query so the first published story keeps the archive canonical and indexability while still appearing only once. The existing exclusion and 12-post pagination resume when additional stories are published.
- Extended the offline destination tests and stubbed category coverage (not real WordPress/SEO Framework integration). Production deployment remains separate.


## 2.0.13

- Replaced the manually curated Selected Work homepage section with automatic Latest Work, showing up to five published posts ordered by original publication date, newest first.
- Added a dedicated query that includes every category and featured posts, ignores sticky promotion, and excludes unpublished statuses, pages, and custom post types without changing other feeds or archive rules.
- Reused the existing category and clean-excerpt helpers, canonical post links, accessible single-link list markup, and responsive styles in the same homepage position. Empty results hide the section.
- Removed the obsolete Selected Work Customizer controls and their unused helpers. The heading is fixed as Latest Work; existing saved theme mods are neither read nor rewritten.
- Added real-WordPress regression coverage for query behavior, rendering, escaping, legacy settings, Customizer isolation, and post-loop cleanup. Preserved the Published Books regression assertions and updated their section-name label.

## 2.0.12

- Added the approved Books destination to Start Here before About, reusing the existing book setting IDs and preserving all other saved destinations.
- Added a compact, responsive Published Books section between Start Here and Selected Work, using the two approved covers, short descriptions, individual book links, and View All Books.
- Added two curated book slots to Customizer so titles, copy, URLs, and cover media can be maintained without rebuilding the layout.
- Scoped all new styling to homepage book elements; preserved the existing identity, Selected Work, social links, navigation, footer, and individual book pages.
- Added focused CLI regression coverage for defaults, saved settings, rendering, escaping, and incomplete book slots.

## 2.0.11

- Renamed the homepage Latest Work feature to Selected Work in front-end and Customizer-facing language to reflect its curated behavior.
- Updated the Customizer section description to describe manually selected featured work rather than automatically latest content.
- Preserved all existing `proof_identity_latest_work_*` setting IDs, compatibility with saved Customizer values, item order, rendering, and homepage behavior.

## 2.0.10

- Changed Projects page Customizer controls to generic numbered slots, with labels such as `Show Card 1`, `Card 1 title`, `Card 1 description`, `Card 1 link label`, and `Card 1 URL` for Cards 1 through 4.
- Preserved existing project-card theme-mod setting IDs and compatibility with saved Customizer values; project content remains editable through Customizer.
- Left Projects page card rendering, Project Notes, pagination, and other theme behavior unchanged.

## 2.0.9

- Moved the complete version history from the README into `CHANGELOG.md`.
- Rebuilt the README around Proof, its architecture, and JimLunsford.com; removed obsolete audit and process language.
- No theme runtime behavior changed.

## 2.0.8

- Changed Proof's license from GPL-2.0-or-later to AGPL-3.0-or-later and updated current repository metadata. No theme behavior changed.

## 2.0.7

- Restricted curated post ID resolution and featured-card rendering to published posts.
- Kept homepage destination and Latest Work cards as single links; link markup in their descriptions now retains its text without creating nested anchors.
- Moved category page size and featured-post exclusions into the WordPress main query, so routing, the feed, and pagination share one result set.
- Clarified public-source scope and setup in `README.md`; added the GPL license text and a focused `.gitignore`.

## 2.0.6

Homepage identity portrait alt-text fix.

- Uses the WordPress Media Library attachment alt text for the homepage identity portrait.
- Falls back to the configured identity name when the attachment alt text is blank.
- Removed `aria-hidden` from the identity portrait wrapper so the meaningful portrait is available to assistive technology.
- Kept image sizing, generated WebP derivatives, loading behavior, visual treatment, and all other theme behavior unchanged.

## 2.0.5

SEO and semantic cleanup pass.

- Replaced the duplicated desktop/mobile “About This Writing” output with one semantic instance in the single-post reading flow.
- Made the editorial note context-aware: recovery-oriented posts keep recovery-specific safety language, general writing gets a broader editorial note, and Projects/Builder Receipts omit unrelated recovery boilerplate.
- Kept explicit recovery and health-adjacent Articles recognizable through their existing taxonomy plus a small recovery-intent fallback for clearly named article slugs.
- Reduced paginated category archives to a lean header and unique post listing on page 2 and later while preserving the full introduction, Start Here links, Core Posts, and recent posts on page 1.
- Preserved featured-post exclusion from the normal archive feed, existing pagination, heading hierarchy, homepage, Projects, Resume, responsive image behavior, and SEO-plugin boundaries.
- Added no theme-level schema, canonical, or robots output.

## 2.0.4

Resume refinement pass.

- Removed the "Professional Resume" kicker above the Resume page title.
- Changed the closing heading to "Let's Talk About the Right Role" so the final call to action is more employment-focused.
- Tightened the Brown County Sheriff's Office entry from three bullets to two so the current jail role does not visually outweigh the career direction the page is meant to support.
- Corrected the Town of Prince's Lakes Reserve Police Officer end date to September 2024.
- Existing Resume layout, selected work, proof links, responsive behavior, and other site templates remain unchanged.

## 2.0.3

Resume page pass.

- Added a native `Resume` page template for the `/resume/` professional hub.
- Added a concise professional header, current positioning, availability line, and direct links to Contact, GitHub, Projects, and The Work.
- Added a responsive four-part Core Capabilities grid for web publishing, product implementation, support/technical operations, and AI-assisted workflows.
- Added Selected Work for Bonumark Stream, JimLunsford.com, and JimLunsford.net.
- Added structured professional experience plus a separate Earlier Technical Experience section so the technical foundation remains visible.
- Added a curated Proof of Work section linking directly to four current Builder Receipts.
- Added Education & Training and a closing employment-focused contact call to action.
- Kept the page inside Proof's existing text-first visual system with rules, restrained typography, editorial rows, and mobile-first responsive behavior.
- The Resume template automatically applies to a page using the `resume` slug and can also be selected manually in the page editor.
- Existing site templates and homepage behavior are unchanged.

## 2.0.2

Homepage portrait performance pass.

- Kept the homepage portrait dimensions and visual treatment unchanged.
- Added responsive `sizes` information for the identity portrait.
- Added a small on-demand avatar cache that creates 160px, 200px, and 400px lossy WebP derivatives from the Customizer-selected portrait.
- The generated derivatives are cached in the uploads directory and reused on later requests.
- Added eager loading and high fetch priority for the above-the-fold identity portrait.
- Falls back to WordPress attachment markup if image optimization is unavailable.


## Version 2.0.1

Homepage Latest Work pass.

- Added a native curated Latest Work section to the identity hub homepage between Start Here and the optional image row.
- Added three editable Latest Work slots in the Theme Customizer with type label, title, short description, and URL controls.
- Preloaded the new slots with Bonumark Stream v0.6.0, the Bonumark Theme Architecture Builder Receipt, and Recovery Standard: Strong Boundaries.
- Styled Latest Work as a lighter editorial list with rules instead of another stack of boxed navigation cards, preserving the homepage visual hierarchy.
- Added responsive behavior so each item becomes a clean stacked row on mobile.
- Added matching critical CSS to avoid a first-paint layout shift on the identity hub.
- Bumped the theme version to 2.0.1.

## Version 2.0.0

Major identity release polish pass.

- Bumped the theme version to 2.0.0.
- Changed the theme author to Jim Lunsford.
- Replaced the bundled WordPress theme screenshot with the current identity hub homepage screenshot.
- Left the v1.0.63 work page project exclusion behavior intact.

## Version 1.0.63

Work page project exclusion pass.

- Updated Recent Published Work on The Work page so posts assigned to the selected Project Writing category are excluded.
- Kept project posts available on the Projects page and their normal individual post URLs.
- Reused the existing Project Writing category slug setting, so the exclusion follows the same category used by the Projects page.
- Left Articles, Notes, Discipline Dispatch, Projects, and category archive behavior unchanged.

## Version 1.0.62

Footer link cleanup pass.

- Removed the hardcoded JimL.fyi link from the footer site-links row.
- Kept JimLunsford.net and Phoenix 2:33 LLC footer links intact.
- Left the rest of the footer structure unchanged.

## Version 1.0.61

Full header description width pass.

- Let archive/category page descriptions use the full available header container width instead of the extra 820px limit.
- Applied the same full-width description behavior to Projects and The Work because they use the shared archive header description class.
- Kept descriptions inside the existing page container, so desktop gains room while mobile stays contained naturally.

## Version 1.0.60

- Widened archive/category page descriptions so the intro text uses more of the available desktop layout.
- Applied the same archive header description width behavior to the Projects and The Work page headers.
- Kept the intro text left-aligned and readable instead of forcing it full-width.
- Added an explicit mobile reset so descriptions stay contained and do not overflow on small screens.

## Version 1.0.59

Projects Customizer cleanup pass.

- Removed the unused Project Writing description Customizer control.
- Removed the unused Project Writing description helper because the Projects page no longer renders that paragraph.
- Kept the Project Writing heading and category slug controls intact.
- Kept the Projects page archive-style layout and pagination behavior intact.

## Version 1.0.58

Projects pagination consistency pass.

- Removed the custom View all project articles link from the Projects page.
- Added real numbered pagination for Project Writing posts using the same proof-pagination markup as category archives.
- Made the Project Writing query respect paged URLs, so additional project article pages can render properly.
- Kept the Projects page hub structure and category-sourced post behavior intact.

## Version 1.0.57

Projects archive consistency pass.

- Refined the Projects page so it visually follows the same archive rhythm as category archive pages.
- Kept the Projects page as a hub while making project-card titles behave like archive/feed titles.
- Removed the custom Project Writing intro paragraph from the rendered Projects template for a cleaner category-style section.
- Restyled the Project Writing archive link to sit closer to the theme pagination/link treatment.

## Version 1.0.56

Project writing integration pass.

- Removed the hardcoded longform Projects page body copy from the page template.
- Kept the Projects page header and project cards intact.
- Added a Project Writing section under the project cards.
- The new section pulls normal WordPress posts from the `projects` category by default.
- Added Customizer controls for the Project Writing heading, description, and category slug.
- Added a View all project articles link to the selected category archive when the category exists.
- Kept project articles as normal WordPress posts instead of creating a custom post type.
- Preserved the existing archive/card styling and empty-state behavior.

## Version 1.0.55

Homepage Customizer cleanup pass.

- Removed legacy homepage Customizer sections and controls that belonged to the old hero, Explore the Site, Current Work, and Follow Along homepage structure.
- Removed the Start Here intro paragraph from the identity hub front page and removed its Customizer control.
- Kept the current identity hub Customizer controls focused on identity, destination links, optional image row, and Follow and Connect links.
- Renamed homepage Customizer sections to Homepage: Identity, Homepage: Start Here Links, Homepage: Image Row, and Homepage: Follow and Connect.
- Preserved generic numbered link slots for both destination links and social/contact links.
- Preserved clean hiding behavior for blank buttons, blank destination links, blank social links, and empty image rows.
- Removed unused legacy homepage template parts and helper functions after confirming they were no longer referenced by active templates.
- Preserved the current homepage design and interior page layouts.

## Version 1.0.54

Homepage professional polish follow-up pass.

- Widened the homepage identity container slightly so the desktop layout breathes better without becoming a wide corporate layout.
- Enlarged and rebalanced the desktop profile image so it carries more visual weight beside the name.
- Rewrote the default Start Here intro so it no longer implies Microblog must also be the first destination card.
- Removed the special first-card treatment from homepage destination links so the cards read as consistent paths instead of a selected state.
- Changed mobile social links back to compact wrapping pills instead of heavy full-width rows.
- Tightened the mobile hero spacing and profile image size slightly while preserving the centered image-above-text layout.
- Softened the mobile footer density with smaller type, tighter line height, and reduced spacing.
- Removed the unused identity location helper left behind after the location field was removed from the homepage.

## Version 1.0.53

Homepage and design system polish pass.

- Refined the identity hub homepage spacing, hierarchy, buttons, and mobile rhythm while keeping the desktop image-left layout and mobile centered image stack.
- Removed the unused Location control from the Homepage: Identity Hub Customizer section because the location line no longer displays on the front page.
- Capitalized the default homepage section headings to Start Here and Follow and Connect.
- Turned the homepage destination links into stronger destination cards with clearer titles, more readable descriptions, a subtle arrow cue, and a restrained first-link emphasis for the primary path.
- Made the social links quieter and more compact so they support the page instead of competing with the main destinations.
- Improved the image row spacing and retained clean hiding behavior when no images are set.
- Added light design-system polish across cards, feeds, projects, framework blocks, buttons, pagination, and key text contrast so interior pages feel connected to the new homepage without being rebuilt.
- Updated the theme screenshot and refreshed theme metadata.

## Version 1.0.52

- Changed Homepage: Identity Links controls to generic numbered fields, Link 1, Link 2, Link 3, and so on, instead of naming the slots after the default destination.
- Changed Homepage: Social Links controls to generic numbered fields so each slot can be repurposed without the Customizer implying a fixed platform.
- Clarified that leaving a title/label or URL blank removes that link from the homepage.
- Reindexed displayed identity and social links after filtering so removed links do not leave layout gaps.

## Version 1.0.51

- Centered the mobile identity heading under the centered profile image.
- Kept the profile image stacked above the identity text on mobile.
- Kept the longer bio paragraph left-aligned for readability.

## Version 1.0.50

- Fixed the inline identity hub critical CSS that was still forcing the compact mobile image-left layout from v1.0.48.
- Mobile now correctly uses the stacked layout with the profile image centered above the identity text.
- Kept the location line removed from the homepage identity area.

## Version 1.0.49

- Restored the mobile identity hub to a stacked hero layout.
- Centered the profile image above the identity text on mobile.
- Preserved the removed location field and the desktop left-image layout from v1.0.48.

## Version 1.0.48

Identity hub compact mobile pass.

- Removed the location line from the front-page identity area so the hero stays focused on name, identity, bio, and action.
- Kept the desktop left-image identity layout intact.
- Changed the mobile identity hero from a stacked poster layout to a compact image-left, copy-right layout.
- Reduced mobile profile image size and tightened spacing so the homepage reads more like a personal identity card.

## Version 1.0.47

Homepage header removal pass.

- Hid the normal site masthead on the identity hub front page by default so the page starts with the personal identity card instead of repeating the site title.
- Kept the normal Proof header intact everywhere else on the site.
- Reused the existing Homepage: Identity Hub setting so the header can be restored from the Customizer if needed.
- Added a front-page body class and small spacing refinements for desktop and mobile when the header is hidden.

## Version 1.0.46

Identity hub mobile hardening pass.

- Converted homepage destination and social links to real list markup so mobile has structure even if cached CSS lags behind.
- Added cache-busting asset versions based on the theme file modification time.
- Added critical identity hub layout styles inline after the main theme stylesheet so the profile image, destination rows, social links, and mobile layout render correctly after updates.
- Tightened mobile destination and social spacing while preserving the identity-card front page direction.

## Version 1.0.45

Identity hub front page pass.

- Replaced the old section-heavy front page with a profile-style identity hub.
- Added a prominent name, profile image, identity line, location, short bio, and primary action buttons.
- Added customizable destination rows for Microblog, The Work, Articles, Projects, Core Frameworks, About, Contact, and optional future links.
- Made the Microblog the first default destination.
- Added an optional four-image homepage row controlled through the Customizer.
- Added a lower social links section with Microblog, X, GitHub, LinkedIn, Contact, and optional Facebook.
- Added a setting to minimize the heavy top navigation on the front page so the identity hub carries first impression.
- Kept articles, archives, projects, pages, framework pages, and the previous homepage settings intact for that release.
- Updated the theme screenshot, metadata, CSS, and Customizer controls.

## Version 1.0.43

- Matched The Work and Projects page layout width to category archive pages.
- Removed the extra custom max-width restrictions from The Work and Projects wrappers.
- Let Projects body copy use the archive-style content width instead of a centered narrow reading column.

## Version 1.0.42

- Reverted the mobile card grid collapse added in 1.0.41 because the previous mobile card layout looked better on the live site.
- Kept the masthead fallback tagline update from 1.0.41.

## Version 1.0.41

- Fixed mobile card grids so homepage, The Work, and Projects card grids collapse to one column on smaller screens.
- Updated the masthead fallback tagline from the old role-based wording to the current site tagline.

## Version 1.0.40
- Removed hardcoded footer links for X, Facebook, LinkedIn, Amazon, and Disciplined Recovery.

## Version 1.0.39

- Tightened homepage hero title line spacing on mobile while preserving forced line breaks.
- Kept each hero title sentence on its own line without the large vertical gaps.

## Version 1.0.36

Homepage Follow Along section.

- Added a customizable Homepage Follow Along section below Current Work.
- Added editable Microblog and Subscribe cards with title, description, link label, and URL controls.
- Kept the section intro width consistent with Explore the Site and Current Work.

## Version 1.0.35

Homepage Current Work intro spacing refinement.

- Widened the homepage section intro text for Explore the Site and Current Work so it uses the available section width consistently.
- Kept the card sections and Customizer settings unchanged.

## Version 1.0.34

Homepage Current Work section release.

- Added a customizable Homepage Current Work section under Explore the Site.
- Added four editable cards for Bonumark Stream, Carceris, The Writing, and The Microblog.
- Added editable link labels and URLs for each Current Work card.
- Set default Current Work links to bonumark.org, carceris.org, /the-work/, and jimlunsford.net.

## Version 1.0.33

Homepage section naming and spacing refinement.

- Renamed the homepage card section default from Start Here to Explore the Site.
- Renamed the Customizer section from Homepage: Start Here to Homepage: Explore the Site.
- Widened the homepage section intro text so it uses the available space instead of sitting in a narrow left column.

## Version 1.0.32

Homepage Start Here section.

- Added a dedicated Homepage: Start Here Customizer section.
- Added a new front-page Start Here section under the hero.
- Added editable homepage cards for About Jim, The Work, Projects, and Microblog.
- Kept The Work page Start Here settings separate so the homepage does not reuse or overwrite those links.

## Version 1.0.31

Projects page public-copy cleanup.

- Removed internal implementation language from the Projects page body copy.
- Replaced references to Customizer/card logic with public-facing language about letting the page grow as projects are ready.

## Version 1.0.30

Projects page card visibility and layout refinement.

- Added Customizer show/hide controls for each Projects page card.
- Set Bonumark Stream and Carceris as the default visible project cards.
- Kept Bonumark and Capsarium available in the Customizer for later use, but hidden by default.
- Updated Projects body copy so it does not present unreleased ideas as released projects.
- Reworked Projects body markup and CSS so the reading copy centers like normal page body content while section dividers stay full-width.

## Version 1.0.29
- Corrected Projects page card heading capitalization.
- Added a wide layout variable used by The Work and Projects templates.
- Changed Projects body layout so the section divider spans the page width while the reading text is centered.

## Version 1.0.28

Projects page template release.

- Added a dedicated Projects page template for the `projects` page slug.
- Matched the same archive-style header pattern used by The Work page.
- Added Customizer controls for the Projects page header description and Start Here URL.
- Added editable project cards for Bonumark, Bonumark Stream, Carceris, and Capsarium.
- Added hardcoded Projects page body copy below the editable cards.
- Added Projects page layout and card styling.

## Version 1.0.27

- Added clean excerpt handling for post feed cards.
- Recent Published Work cards now strip subscription forms, signup shortcodes, block comments, and repeated email signup CTA text before generating excerpts.
- Updated the archive feed item template to use the cleaned excerpt helper instead of raw `the_excerpt()`.

## Version 1.0.26

- Added an archive-style header to the The Work page template.
- The Work page now shows the page title, a Customizer-editable description, Start Here and Subscribe links, and then the standard section divider.
- Added Customizer controls for The Work page header description and Start Here URL.

## Version 1.0.25

The Work page relocation release.

- Added a dedicated The Work page template for the `the-work` page slug.
- Moved the former below-hero homepage sections into The Work page template.
- Kept Start Here, Problem Routing, and Five Pillars powered by the existing Customizer settings.
- Moved Recent Published Work into a reusable dynamic query helper so it can render on The Work page.
- Simplified the front page so it now renders the hero only.
- Updated the default hero button URL to `/the-work/` for new installs or unset Customizer values.
- Renamed the relevant Customizer section labels from Front Page to The Work Page while preserving saved setting IDs.

## Version 1.0.24

Front-page hero title line break release.

- Split the front-page hero title into sentence-based display lines.
- Added a dedicated hero title line class so each sentence can render on its own line.
- Increased the hero title max width so the final line does not wrap awkwardly on desktop.

## Version 1.0.23

Front-page hero identity update.

- Updated default front-page hero copy for the broader JimLunsford.com direction.
- Replaced the hardcoded hero Subscribe button with customizable hero button label and URL settings.
- Set the default hero button to Start Here and link it to the About page.
- Broadened theme description, footer note default, and author block default away from the older narrow doctrine framing.

## Version 1.0.22

SEO link-text hardening release.

- Replaced the previous `aria-label` only fix with hidden descriptive text inside each post-feed Read more link.
- Visible text still stays as "Read more," but the actual link text now includes the post title for Lighthouse, screen readers, and crawlers.

## Version 1.0.21

SEO and accessibility refinement release.

- Updated archive and post-feed "Read more" links so their accessible names include the post title while keeping the visible text unchanged.
- This addresses the PageSpeed/Lighthouse warning that generic links do not have descriptive text.

## Version 1.0.20

Cleanup and hardening release.

- Fixed duplicate search field IDs by generating a unique search input ID for every rendered search form.
- Removed the mobile metadata `aria-hidden` issue so visible mobile post metadata is available to assistive technology.
- Added a skip link after `wp_body_open()`.
- Improved category pagination markup with an accessible navigation wrapper.
- Escaped pagination output with `wp_kses_post()`.
- Switched the footer year to WordPress-native `wp_date()`.
- Escaped visible site name and description output where direct `bloginfo()` calls were used.
- Added `wp_link_pages()` support to posts and pages.
- Removed comment-related theme support and theme tags because comments are not used on jimlunsford.com.
- Added progressive enhancement for the primary navigation so it remains available if JavaScript fails.
- Cleaned the changelog into a single source of truth.

## Recent version history

- 1.0.55: Cleaned the homepage Customizer around the identity hub, removed the Start Here intro, and removed unused legacy homepage code.
- 1.0.54: Widened the identity hub, removed the selected-looking first-card state, restored compact mobile social pills, tightened mobile spacing, and softened the mobile footer.
- 1.0.53: Polished the homepage identity hub, destination cards, social links, mobile rhythm, screenshot, and shared design-system details.
- 1.0.52: Made homepage identity and social link Customizer controls generic numbered slots and hardened hidden-link filtering.
- 1.0.51: Centered the mobile identity heading under the centered profile image while keeping the bio readable.
- 1.0.50: Fixed inline critical CSS so mobile correctly stacks the centered profile image above the identity text.
- 1.0.49: Restored the mobile identity hub to a stacked hero layout.
- 1.0.48: Removed the location line and briefly tested compact mobile identity row.
- 1.0.47: Hid the normal site header on the identity hub front page.
- 1.0.46: Hardened mobile identity hub link structure and cache-busting.
- 1.0.45: Added identity hub front page with profile hero, destination links, image row, social links, and minimized front-page navigation.
- 1.0.34: Added a customizable Homepage Current Work section with four cards.
- 1.0.33: Renamed the homepage section to Explore the Site and widened the section intro text.
- 1.0.32: Added a customizable Homepage Start Here section under the hero.
- 1.0.31: Removed internal implementation language from the Projects page body copy.
- 1.0.30: Added Projects card visibility controls, defaulted cards to released projects only, and centered Projects body copy.
- 1.0.29: Fixed Projects page heading capitalization and centered reading body while keeping full-width dividers.
- 1.0.28: Added Projects page template, editable project cards, and hardcoded Projects body copy.
- 1.0.27: Cleaned post feed excerpts so signup forms and subscription CTA text do not appear in Recent Published Work.
- 1.0.26: Added archive-style header controls to The Work page template.
- 1.0.25: Former below-hero homepage sections moved to The Work page template.
- 1.0.24: Hero title sentences now render as separate lines.
- 1.0.23: Front-page hero copy defaults updated and hero button made customizable.
- 1.0.22: Hidden descriptive post-title text added inside post-feed Read more links.
- 1.0.21: Descriptive accessible labels for post-feed Read more links.
- 1.0.20: Cleanup and hardening pass.
- 1.0.19: Current production baseline before cleanup pass.
- 1.0.18: Prior design and behavior refinements.
- 1.0.17: Prior design and behavior refinements.
- 1.0.16: Prior design and behavior refinements.
- 1.0.15: Prior design and behavior refinements.
- 1.0.14: Prior design and behavior refinements.
- 1.0.13: Prior design and behavior refinements.
