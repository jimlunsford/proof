# Proof

Proof is a custom WordPress theme developed specifically for independent authorship, long-form content, books, and digital publishing. It runs JimLunsford.com, and it is made for an author who both builds and writes. The homepage gives building and writing equal doors. Articles are set for long reading, and the books have their own place. The Projects page shows each project with its links, its status, and its build notes. When Build Activity is turned on, the page also shows the projects' activity on GitHub. It is a classic theme in PHP, CSS, and JavaScript, with no build step, and it never rewrites a saved setting, so an update keeps the site's own words.

Live website: [JimLunsford.com](https://jimlunsford.com/).

## Screenshots

The screenshots show JimLunsford.com. They were taken on December 18, 2026.

![The homepage at desktop width: the site's name, Jim Lunsford, and its tagline, Software Builder and Writer, beside the menu and a Search button; the hero, with Jim's portrait, his name, a short introduction, and two buttons, See What I Build and Read What I Write; What I'm Building, the first three project cards, each with Visit Site, Source, and Build Notes links, beside Latest Writing, the three newest posts; Start Here, with three links; and Published Books, four book cards, each with its cover, its title, a short description, and an Explore Book link](docs/images/home-desktop.png)

<table>
<thead><tr><th>The Projects page</th><th>An article</th></tr></thead>
<tbody><tr><td valign="top"><img src="docs/images/projects-desktop.png" alt="The Projects page at desktop width, from What I Am Building to Build Activity: five project cards, Free Country, Bonumark Stream, Legend of the Green Dragon: Resurrection, Only Empowerment, and Proof, each with its description and links such as Visit Site, Source, and Build Notes; then Build Activity, a graph of squares, one for each day since August 2, 2026, blue on days with GitHub contributions and darker on busier days, beside three counts for December, for project commits, pull requests merged, and active days; and under them Recently Shipped, a table of each project's latest shipped work with its date and a Build Notes link, and the date it was updated" width="384"></td><td valign="top"><img src="docs/images/article-desktop.png" alt="An article at desktop width, Builder Receipt: Proof 2.8.0 and Build Activity: the site's header; at the left, its published date, reading time, and category; in the middle, its title, its opening paragraph, and its first section, A Block, Not a Page; and at the right, the author block, with Jim's portrait, his name, a short bio, and a link to the full About page" width="384"></td></tr></tbody>
</table>

| The homepage on a phone | Build Activity on a phone | The article on a phone |
|---|---|---|
| <img src="docs/images/home-phone.png" alt="The homepage on a phone 390 pixels wide: the site's name and tagline with a Menu button, Jim's portrait, his name, the short introduction, the two buttons stacked, and the What I'm Building heading" width="240"> | <img src="docs/images/build-activity-phone.png" alt="Build Activity on a phone 390 pixels wide: its heading and sentence, the graph scrolled to its newest weeks, the legend, and the three counts for December stacked under it" width="240"> | <img src="docs/images/article-phone.png" alt="The same article on a phone 390 pixels wide: the site's name and tagline with a Menu button, its title, its published date, reading time, and category, its opening paragraph, and the start of A Block, Not a Page" width="240"> |

## What It Does

This describes `main`. The [changelog](CHANGELOG.md) says what each version changed, and the [theme maintenance guide](docs/THEME-MAINTENANCE.md) says how each part works and where its settings are.

**Homepage.** The hero introduces the author, with two buttons of equal weight, one into what they build and one into what they write. Build / Write follows it: the first project cards beside the newest posts, which change as posts are published. Then come Start Here's destinations, the published books with their covers, and Follow's links, each edited in the Customizer and hidden when left empty. Details: [Homepage and Customizer](docs/THEME-MAINTENANCE.md#homepage-and-customizer), [Build / Write](docs/THEME-MAINTENANCE.md#build--write), and [Automatic Latest Work](docs/THEME-MAINTENANCE.md#automatic-latest-work).

**Articles.** An article has a reading column with its published date, reading time, and category beside it, an author block, and its sources and support when it has them. Text follows the reader's browser text size, and the theme loads no web fonts. A post in a series links the previous and next posts in it, and an excerpt never shows a password-protected post's text. Details: the [article's template parts](template-parts/post/), [Presentation](docs/THEME-MAINTENANCE.md#presentation), [Series navigation](docs/THEME-MAINTENANCE.md#series-navigation), and [Excerpts and protected content](docs/THEME-MAINTENANCE.md#excerpts-and-protected-content).

**Projects.** The Projects page lists the project cards, edited in the Customizer. Each card has a title, a description, an optional status line, such as a version and a date, and links to the live site, the source, and its Build Notes: the archive of a tag the card names, linked once a post with that tag is published. Cards can be hidden and put in any order, and the homepage shows the first of them. Under the cards, Project Notes lists the project posts a page at a time. Each page gets its own canonical address and structured data through The SEO Framework, and a page past the last one is a true 404. Details: [Projects](docs/THEME-MAINTENANCE.md#projects).

**Build Activity.** It is off until a GitHub username is saved, a token is defined in `wp-config.php`, and a fetch has saved data. Then page one of Projects shows a graph of the user's GitHub contributions, the month's commits, merged pull requests, and active days, and Recently Shipped: each project's newest merged pull request or release. WordPress cron fetches the data from GitHub, and a page load only reads the saved copy. The token goes only to GitHub and is never saved, printed, or sent to the browser, and a private repository is dropped before anything is saved. Details: [Projects](docs/THEME-MAINTENANCE.md#projects), under Build Activity, and the [2.8.0 verification record](tests/evidence/2.8.0.md).

**Footer.** The footer shows the site's menu, if one is assigned, a copyright line, the Contact and policy links, related sites and a note. Its copyright line is a Customizer setting, **Footer copyright line** under **Proof Theme**, that takes plain text and links. Empty, it prints the current year and the site name. Details: [Shared Footer](docs/THEME-MAINTENANCE.md#shared-footer).

**The Work and archives.** The Work is the writing hub: Start Here cards, an index of the writing categories with AI & Tech first, and the newest posts. A category archive opens with its introduction and can feature a story, a tag that a project card names becomes that project's Build Notes archive, and a search with no results offers the same routes as the 404 page. Cards and lists share one design: a card that goes to one place is clickable anywhere, and its title is its only link. Details: [The Work](docs/THEME-MAINTENANCE.md#the-work), [featured stories](docs/THEME-MAINTENANCE.md#law-enforcement--corrections), [Shared items](docs/THEME-MAINTENANCE.md#shared-items), and [search](docs/THEME-MAINTENANCE.md#navigation-and-search).

**Navigation and accessibility.** The menu sits in a row beside the site's name when it fits, and behind a Menu button when it doesn't, when it has submenus, and on phones. Escape closes it and returns focus to a visible control, and with JavaScript off or blocked the menu still shows as plain links. Every label is in title case, keyboard focus is visible, and smooth scrolling stops when the reader asks for reduced motion. Details: [Navigation and search](docs/THEME-MAINTENANCE.md#navigation-and-search) and [Labels](docs/THEME-MAINTENANCE.md#labels).

**Résumé.** A page template prints the résumé from the theme's own source, and its list of project writing updates by itself as Projects posts are published. Details: [Résumé](docs/THEME-MAINTENANCE.md#résumé).

## How It Was Built

Jim Lunsford directs the project. He decides what it does and what each change must do, and he approves every merge and every release to JimLunsford.com. AI tools write the code and the documents. By the Git history of `main` at commit `fae0772` (December 18, 2026), 69 commits:

- **ChatGPT (OpenAI)**, September 25 to November 29, 2026: 42 commits, written with ChatGPT and committed under Jim's name.
- **Claude (Anthropic), through Claude Code**, December 4 to December 18, 2026: 11 commits, one for each version from 2.0.23 to 2.8.0.
- **Merges:** 16 merge commits, each a merged pull request, from September 26 to November 16, 2026.

Since December 4, each version is one pull request from a Claude Code session, with its tests, its changelog entry, and its verification record, squashed into one commit when it merges. Since 2.0.16, GitHub Actions has run the [Theme checks](.github/workflows/checks.yml) on every push and pull request. Today they are PHP and JavaScript syntax and the offline suites on PHP 7.4 and 8.3, the HTTP suite on two pinned WordPress and SEO Framework stacks, and the browser suite in Chromium. The HTTP and browser suites build a disposable WordPress site in WordPress Playground, with sample content, and never touch a real one ([testing guide](tests/README.md)). Since 2.5.0 the HTTP suite also renders pages with the previous version from the same database and compares them with the new version's byte for byte, apart from what the new version is meant to change. Each version from 2.0.23 on has a [verification record](tests/evidence/) with its test results. A pull request merges only when Jim says so.

## Run It

**What you need:** WordPress 6.4 or newer and PHP 7.4 or newer, as [style.css](style.css) states.

**Optional:** [The SEO Framework](https://theseoframework.com/), whose metadata Proof corrects for the pages of Projects, and, for Build Activity, a fine-grained GitHub token that reads public repositories only, defined as `PROOF_GITHUB_TOKEN` in `wp-config.php`.

To install it, put the theme's files in `wp-content/themes/proof`, activate Proof under **Appearance > Themes**, and fill in its sections under **Appearance > Customize**. Proof is made for JimLunsford.com: its defaults are that site's copy and addresses, and its Projects, The Work, and résumé templates expect that site's pages. Review them before using it on another site. The [theme maintenance guide](docs/THEME-MAINTENANCE.md) explains each setting.

To run the tests, you need PHP for the offline suites, and Node.js 24.18 or newer with npm 11.16 or newer for the HTTP and browser suites. They run only on disposable WordPress sites. The [testing guide](tests/README.md) has every command.

## Status

- **Current version:** 2.9.1, the version `main` carries in [style.css](style.css).
- **Live on JimLunsford.com:** 2.9.0, since December 21, 2026, merged through [PR #34](https://github.com/jimlunsford/proof/pull/34). Its [changelog entry](CHANGELOG.md#290) records it.
- **Not covered by the checks:** MariaDB and MySQL, a production server's cache and PHP setup, screen readers, Safari, and real phones. The [testing guide](tests/README.md#scope-and-interpretation) says what the checks establish, and the [2.9.1 verification record](tests/evidence/2.9.1.md#not-covered-here) what that version's did not cover.

## Documents

- [Theme maintenance](docs/THEME-MAINTENANCE.md): how each part works, its settings and files, and the rules for changing them
- [Testing guide](tests/README.md): every suite, how to run it, and what it covers
- [Verification records](tests/evidence/): the test results of each version from 2.0.23 on, and of 2.0.16 and 2.0.17
- [Changelog](CHANGELOG.md): what each version changed
- [Theme checks](.github/workflows/checks.yml): the CI workflow
- [LICENSE](LICENSE): the license text

## License and Credits

Proof is free software, licensed under **AGPL-3.0-or-later**: the GNU Affero General Public License, version 3 or any later version. [LICENSE](LICENSE) holds the license text, [NOTICE](NOTICE) names the copyright holder, Jim Lunsford, and the header of [style.css](style.css) names it. Versions before 2.0.8 were released under GPL-2.0-or-later ([changelog](CHANGELOG.md#208)). Proof bundles no third-party code or fonts. Its tests use WordPress, The SEO Framework, Redirection, WordPress Playground, and Playwright, each under its own license, and none of them ships with the theme.

A [Phoenix 2:33 LLC](https://phoenix233.com) Project by [Jim Lunsford](https://jimlunsford.com).

## About the Maintainer

Jim Lunsford builds and maintains web applications, browser games, and publishing software, using AI workflows he built for coding and publishing. He writes the requirements and the build plan, directs the implementation with AI, tests what comes back, and decides what ships.

Featured projects:

- **[Free Country](https://github.com/jimlunsford/freecountry):** A free-to-play browser game for phones. Columbus, Indiana, has fallen to an invasion, and you stayed to fight to take it back. Each day you patrol, fight, and level up, working toward the bosses who hold the town. In development. Launching at [freecountrygame.com](https://freecountrygame.com/). [How it's built](https://jimlunsford.com/free-country-the-game-im-building/).
- **[Bonumark Stream](https://github.com/jimlunsford/bonumarkstream):** An open-source microblogging and independent publishing platform built with PHP and MariaDB. Features include content portability, customizable themes, and optional ActivityPub federation. [Project website](https://bonumark.org/).
- **[Legend of the Green Dragon: Resurrection](https://github.com/jimlunsford/legend-of-the-green-dragon-resurrection):** The preservation and modernization of a classic browser-based role-playing game. Updated for modern PHP and database environments, with substantial security improvements and a redesigned responsive interface. [Live website](https://legendofthegreendragon.com/).
- **[Only Empowerment](https://github.com/jimlunsford/only-empowerment):** A free, privacy-focused interactive educational platform built around four original personal development frameworks. Developed with TypeScript, Preact, and Vite, with an emphasis on accessibility and user privacy. [Live website](https://onlyempowerment.com/).
- **Proof:** this project.

Work with Jim: [Work With Jim](https://jimlunsford.com/work-with-jim/), or his [contact page](https://jimlunsford.com/contact-jim-lunsford/).
