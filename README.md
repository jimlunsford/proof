# Proof

**A custom WordPress theme for publishing, projects, and professional work.**

Proof powers [JimLunsford.com](https://jimlunsford.com/), bringing articles, books, educational frameworks, software projects, and a professional résumé into one website.

Built and maintained by [Jim Lunsford](https://github.com/jimlunsford), it combines layouts tailored to the site’s content with WordPress publishing and editing tools.

[Live website](https://jimlunsford.com/) · [Projects](https://jimlunsford.com/projects/) · [Résumé](https://jimlunsford.com/resume/)

## What it supports

- **Homepage:** A personal introduction with equal routes into building and writing, three current projects beside the three latest posts, curated destinations, published books, an optional Open to Work section, and follow links.
- **Long-form publishing:** Article layouts, metadata, author information, supporting sources, and typography for sustained reading.
- **Books and frameworks:** Homepage book features and dedicated pages for published work and educational material.
- **Project portfolio:** Curated software projects with an optional status line and links to each live site, its source and its build notes, an optional Build Activity block with GitHub contributions and what each project last shipped, the same optional Open to Work section as the homepage, and a paginated archive of project writing.
- **Professional résumé:** Capabilities, selected applications, employment history, and a Proof of Work section that automatically displays the four newest Projects articles.
- **Editorial archives:** Category introductions, featured stories, and paginated article lists.
- **Navigation and search:** Responsive menus, keyboard controls, visible focus indicators, and site search.

## Design and architecture

Proof is a classic WordPress theme built with PHP, CSS, and JavaScript. The theme itself requires no frontend framework or asset build step. Its integration and browser tests use a separate Node.js toolchain.

Reusable template parts handle homepage sections, article components, and archive listings. Shared helpers manage content selection and presentation, while WordPress handles posts, pages, media, permissions, and publishing.

The homepage and editorial pages serve different purposes. The homepage introduces the person and provides routes into the work. Articles prioritize reading. Project and résumé pages give visitors concrete examples of professional and technical experience.

Selected homepage content is editable through the WordPress Customizer, including destination links, book features, the Open to Work section, and social links. Existing setting identities are preserved as the theme evolves so updates retain saved content.

[The SEO Framework](https://theseoframework.com/) supplies standard SEO metadata. Proof includes a focused integration for its custom Projects pagination, covering canonical URLs, structured-data references, legacy routes, and out-of-range responses.

## Development and verification

I define the requirements, direct AI-assisted implementation, review the results, and manage testing, documentation, releases, and production maintenance.

The repository includes automated checks for:

- PHP and JavaScript syntax.
- Content selection, template output, and escaping.
- Publication status and password-protected excerpts.
- Pagination, redirects, canonical URLs, and SEO metadata.
- Keyboard navigation, link behavior, responsive layouts, and horizontal overflow.

GitHub Actions runs offline checks on PHP 7.4 and 8.3, WordPress integration tests against two pinned stacks, and Chromium browser acceptance tests.

Integration tests run in disposable WordPress environments. They do not use the production site or its database. The [testing guide](https://github.com/jimlunsford/proof/blob/main/tests/README.md) explains setup, coverage, and limitations.

## Working with the source

Proof is tailored to JimLunsford.com. Its templates and defaults reference the site’s content, URLs, categories, and media. Adapting it to another website requires reviewing those assumptions.

The repository contains theme source, tests, and documentation. The production database, uploaded media, credentials, and WordPress configuration are maintained separately. Build Activity reads its GitHub token from `wp-config.php`; the [theme maintenance guide](https://github.com/jimlunsford/proof/blob/main/docs/THEME-MAINTENANCE.md) names the constant and the token's permissions.

**Theme requirements:** WordPress 6.4 or newer and PHP 7.4 or newer. Compatibility metadata is recorded in `style.css`; changes are documented in the changelog.

## Documentation

- [Theme maintenance](https://github.com/jimlunsford/proof/blob/main/docs/THEME-MAINTENANCE.md)
- [Testing guide](https://github.com/jimlunsford/proof/blob/main/tests/README.md)
- [Version history](https://github.com/jimlunsford/proof/blob/main/CHANGELOG.md)

## License

[GNU Affero General Public License v3.0 or later](https://github.com/jimlunsford/proof/blob/main/LICENSE).
