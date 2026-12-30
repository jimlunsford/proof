/** Real Chromium acceptance against an explicitly disposable local WP fixture. */
import assert from 'node:assert/strict';
import { mkdir, readFile, writeFile } from 'node:fs/promises';
import path from 'node:path';
import { isDeepStrictEqual as equal } from 'node:util';

const base = new URL(process.env.PROOF_TEST_BASE_URL || 'http://127.0.0.1:9482/');
assert.equal(process.env.PROOF_DISPOSABLE_BROWSER_TEST, '1', 'Opt in to disposable browser checks.');
assert.ok(['127.0.0.1', 'localhost', '[::1]'].includes(base.hostname), 'Only a local fixture is allowed.');
assert.equal(base.protocol, 'http:', 'Use the isolated local HTTP fixture.');
const { chromium } = await import(process.env.PROOF_PLAYWRIGHT_MODULE || 'playwright');
const browser = await chromium.launch({
	...(process.env.PROOF_BROWSER_EXECUTABLE ? { executablePath: process.env.PROOF_BROWSER_EXECUTABLE } : {}),
	args: ['--no-sandbox', '--disable-dev-shm-usage'],
});
const output = process.env.PROOF_BROWSER_OUTPUT;
if (output) await mkdir(output, { recursive: true });
const results = { browser: browser.version(), checks: [], pages: [] };
const check = (condition, message) => {
	assert.ok(condition, message);
	results.checks.push(message);
};
// 2.1.0: The Work's Browse All Writing index for the fixture's categories.
const writingIndex = [['Articles', '6 posts', 'articles'], ['Notes', '4 posts', 'notes'], ['Discipline Dispatch', '3 posts', 'discipline-dispatch'], ['Recovery Standards', '3 posts', 'recovery-standards'], ['Recovery Beyond AA', '2 posts', 'recovery-beyond-aa'], ['Law Enforcement & Corrections', '1 post', 'law-enforcement-corrections']]
	.map(([name, count, slug]) => [name, count, new URL(`/category/${slug}/`, base).href]);
// 2.2.0: the fixture's saved hero buttons and project cards (browser-fixture.php),
// its three newest posts, and the Open to Work copy the homepage shows,
// which the fixture saves since 2.7.0 and Projects doesn't print since 2.9.3.
const site = route => new URL(route, base).href;
const heroButtons = [['See What I Build', site('/projects/')], ['Read What I Write', site('/the-work/')]];
// Since 2.4.0 card one also links to its Build Notes, the archive of its notes tag.
const projectCards = [
	['Fixture Web Application', [['Visit Site', 'https://webapp.example/'], ['Source', 'https://github.com/proof-fixture/web-application'], ['Build Notes', site('/tag/fixture-build-notes/')]]],
	['Fixture Browser Game', [['Source', 'https://github.com/proof-fixture/browser-game']]],
	['Fixture Recovery Notes', []],
	['Fixture WordPress Plugin', [['Plugin page', 'https://plugin.example/'], ['Source', 'https://github.com/proof-fixture/wordpress-plugin']]],
];
const newestPosts = ['Browser Acceptance Article', 'Why I Loved the Work', 'Project fixture 1'];
const openToWorkCopy = {
	heading: 'Website Repair and Upkeep',
	// Since 2.7.0 the theme ships no copy: these are the fixture's neutral
	// paragraphs.
	paragraphs: ['First fixture paragraph, saved for the browser checks.', 'Second fixture paragraph.'],
	links: [['See Services', 'https://phoenix233.com/services.html'], ['Work With Jim', site('/work-with-jim/')], ['Contact', site('/contact-jim-lunsford/')]],
	// Since 2.9.2 the one button leads to the services page, in the same tab.
	buttons: [['See Services', 'https://phoenix233.com/services.html', 'noopener noreferrer', null, 'proof-button proof-button-primary']],
};
// The homepage Open to Work section's computed styles and link layout, which
// must match the values captured from 2.1.0 in seo-integration/open-to-work-2.1.0.json.
const openToWork210 = JSON.parse(await readFile(new URL('./seo-integration/open-to-work-2.1.0.json', import.meta.url), 'utf8')).widths;
const openToWorkStyle = () => {
	const properties = ['display', 'margin-top', 'margin-right', 'margin-bottom', 'margin-left', 'padding-top', 'padding-right', 'padding-bottom', 'padding-left', 'font-size', 'font-weight', 'font-style', 'line-height', 'letter-spacing', 'text-transform', 'text-align', 'color', 'background-color', 'border-top', 'border-right', 'border-bottom', 'border-left', 'border-radius', 'text-decoration-line', 'text-underline-offset', 'gap', 'max-width', 'align-items', 'justify-content', 'flex-wrap', 'flex-direction', 'box-sizing', 'min-height'];
	const section = document.querySelector('.proof-identity-opportunities');
	const actions = section.querySelector('.proof-identity-actions');
	const links = [...actions.querySelectorAll('a')];
	const elements = { section, heading: section.querySelector('.proof-identity-section-heading'), title: section.querySelector('h2'), first: section.querySelectorAll('p')[0], second: section.querySelectorAll('p')[1], actions, resume: links[0], work: links[1], contact: links[2] };
	const styles = Object.fromEntries(Object.entries(elements).map(([name, element]) => {
		const style = getComputedStyle(element);
		return [name, Object.fromEntries(properties.map(property => [property, style.getPropertyValue(property)]))];
	}));
	const row = actions.getBoundingClientRect(), boxes = links.map(link => link.getBoundingClientRect());
	return { styles, resumeFillsRow: Math.abs(boxes[0].width - row.width) < 0.5, linksOnOneLine: boxes.every(box => Math.abs(box.top + box.height / 2 - (boxes[0].top + boxes[0].height / 2)) < 1) };
};
const homeState = page => page.evaluate(() => {
	const box = element => element ? element.getBoundingClientRect().toJSON() : null;
	const text = element => element?.textContent.trim();
	const hero = document.querySelector('.proof-identity-hero-actions');
	const buttons = hero ? [...hero.querySelectorAll('a')] : [];
	// Every computed property except the six that report the box's laid-out size,
	// which can differ by a fraction of a pixel; sizes are compared separately.
	const sizes = ['width', 'height', 'inline-size', 'block-size', 'transform-origin', 'perspective-origin'];
	const styles = buttons.map(button => {
		const style = getComputedStyle(button);
		return [...style].filter(name => !sizes.includes(name)).map(name => `${name}: ${style.getPropertyValue(name)}`);
	});
	const section = document.querySelector('.proof-identity-build-write');
	const names = [['proof-identity-card', 'hero'], ['proof-identity-build-write', 'build-write'], ['proof-identity-destinations', 'start-here'], ['proof-identity-books', 'books'], ['proof-identity-opportunities', 'open-to-work'], ['proof-identity-social', 'follow']];
	const opportunities = document.querySelector('.proof-identity-opportunities');
	return {
		js: document.documentElement.classList.contains('js'),
		buttons: buttons.map(button => ({ text: text(button), href: button.href, className: button.className, ...box(button) })),
		styleDifferences: styles.length === 2 ? styles[0].filter((value, index) => value !== styles[1][index]) : ['two buttons expected'],
		copy: box(hero?.parentElement),
		sections: [...document.querySelector('.proof-identity-home').children].map(element => names.find(([name]) => element.classList.contains(name))?.[1] ?? element.className),
		hero: box(document.querySelector('.proof-identity-card')),
		startHere: box(document.querySelector('.proof-identity-destinations')),
		section: box(section),
		columns: [...(section?.children ?? [])].map(column => ({ className: column.className, heading: text(column.querySelector('h2')), contained: column.scrollWidth <= column.clientWidth, ...box(column) })),
		projects: [...document.querySelectorAll('.proof-identity-project-item')].map(item => ({ title: text(item.querySelector('h3')), description: text(item.querySelector('.proof-identity-project-description')), links: [...item.querySelectorAll('.proof-project-card-links a')].map(link => [text(link), link.href]) })),
		posts: [...document.querySelectorAll('.proof-identity-latest-item')].map(item => text(item.querySelector('.proof-identity-latest-title'))),
		more: [...document.querySelectorAll('.proof-identity-build-write-more a')].map(link => [text(link), link.href]),
		openToWork: opportunities && { heading: text(opportunities.querySelector('h2')), paragraphs: [...opportunities.querySelectorAll('p')].map(text), links: [...opportunities.querySelectorAll('a')].map(link => [text(link), link.href]), buttons: [...opportunities.querySelectorAll('.proof-button')].map(link => [text(link), link.getAttribute('href'), link.getAttribute('rel'), link.getAttribute('target'), link.className]) },
		overflow: document.documentElement.scrollWidth > innerWidth,
	};
});
// The hero's two buttons share one computed style and size: side by side above
// 640 pixels, stacked at the copy's full width at 640 and below. Build / Write
// follows the hero, in two equal columns above 880 pixels and stacked below.
const checkHome = (state, width, label) => {
	check(equal(state.buttons.map(({ text, href }) => [text, href]), heroButtons) && state.buttons.every(button => button.className === 'proof-button proof-button-primary'), `${label}: the hero shows both saved buttons in the filled primary style`);
	check(state.styleDifferences.length === 0, `${label}: the hero buttons have identical computed styles${state.styleDifferences.length ? ` (${state.styleDifferences.slice(0, 4).join('; ')})` : ''}`);
	const [first, second] = state.buttons;
	check(Math.abs(first.width - second.width) < 0.5 && Math.abs(first.height - second.height) < 0.5, `${label}: the hero buttons are the same size (${first.width.toFixed(1)} by ${first.height.toFixed(1)} pixels)`);
	check(width > 640
		? Math.abs(first.top - second.top) < 0.5 && second.left >= first.right && second.right <= state.copy.right + 0.5
		: second.top >= first.bottom && [first, second].every(button => Math.abs(button.left - state.copy.left) < 0.5 && Math.abs(button.width - state.copy.width) < 0.5),
	`${label}: the hero buttons ${width > 640 ? 'sit side by side' : 'stack at full width'}`);
	check(equal(state.sections.slice(0, 5), ['hero', 'build-write', 'start-here', 'books', 'open-to-work']) && state.section.top >= state.hero.bottom - 0.5 && state.startHere.top >= state.section.bottom - 0.5, `${label}: Build / Write sits between the hero and Start Here, before Published Books and Open to Work`);
	const [building, writing] = state.columns;
	check(state.columns.length === 2 && building.className === 'proof-identity-section proof-identity-building' && building.heading === 'What I’m Building' && writing.className === 'proof-identity-section proof-identity-latest-work' && writing.heading === 'Latest Writing', `${label}: Build / Write has What I’m Building, then Latest Writing`);
	check(width > 880
		? Math.abs(building.top - writing.top) < 0.5 && writing.left >= building.right && Math.abs(building.width - writing.width) < 0.5 && building.width >= 400
		: writing.top >= building.bottom - 0.5 && [building, writing].every(column => Math.abs(column.width - state.section.width) < 0.5 && Math.abs(column.left - state.section.left) < 0.5),
	`${label}: ${width > 880 ? `two equal columns side by side, ${building.width.toFixed(1)} pixels each` : 'columns stacked at full width, building first'}`);
	check(state.columns.every(column => column.contained) && state.section.right <= width && !state.overflow, `${label}: Build / Write fits without horizontal overflow`);
	check(equal(state.projects.map(({ title, links }) => [title, links]), projectCards.slice(0, 3)), `${label}: the first three project cards, with their link labels and destinations`);
	const words = state.projects[0].description.split(/\s+/);
	check(words.length === 25 && words.at(-1) === 'Projects…' && state.projects[1].description === 'A synthetic browser game whose only URL is its GitHub repository.', `${label}: card descriptions trimmed to 25 words`);
	check(equal(state.posts, newestPosts), `${label}: Latest Writing shows the three newest posts`);
	check(equal(state.more, [['All Projects', site('/projects/')], ['All Writing', site('/the-work/')]]), `${label}: All Projects and All Writing links`);
	check(equal(state.openToWork, openToWorkCopy), `${label}: Open to Work keeps its copy and links`);
};
const projectsState = page => page.evaluate(() => {
	const box = element => element ? element.getBoundingClientRect().toJSON() : null;
	const text = element => element?.textContent.trim();
	const cards = [...document.querySelectorAll('.proof-project-card')];
	return {
		js: document.documentElement.classList.contains('js'),
		sections: [...document.querySelector('.proof-projects-page').children].map(element => element.classList[0]),
		cards: cards.map(card => [text(card.querySelector('h3')), [...card.querySelectorAll('.proof-project-card-links a')].map(link => [text(link), link.href])]),
		rows: cards.map(card => card.querySelectorAll('.proof-project-card-links').length),
		linkedTitles: document.querySelectorAll('.proof-project-card h3 a').length,
		description: text(document.querySelector('.proof-project-card-description')),
		// The homepage's Open to Work section, by its classes, its button's address and its text.
		openToWork: [document.querySelectorAll('[class*="open-to-work"], [id*="open-to-work"], .proof-identity-opportunities').length, document.querySelectorAll('a[href*="phoenix233.com/services"]').length, document.body.textContent],
		boxes: ['.proof-project-cards', '.proof-project-writing'].map(selector => box(document.querySelector(selector))),
		overflow: document.documentElement.scrollWidth > innerWidth,
	};
});
// Since 2.9.3 Projects prints no part of the homepage's Open to Work section,
// though its copy is saved.
const noOpenToWork = ([elements, links, text]) => elements === 0 && links === 0 && ![openToWorkCopy.heading, ...openToWorkCopy.paragraphs, 'See Services'].some(copy => text.includes(copy));
// Projects page one: plain card titles with link rows, then, since 2.9.3, the
// writing right below them.
const checkProjects = (state, label) => {
	check(equal(state.cards, projectCards) && equal(state.rows, [1, 1, 0, 1]) && state.linkedTitles === 0, `${label}: plain card titles; card URLs and source URLs labeled; no link row without URLs`);
	check(state.description === 'A synthetic web application card whose description runs past the homepage limit, so the homepage must trim it to about twenty-five words while the Projects page keeps every word of it intact.', `${label}: card descriptions in full`);
	check(equal(state.sections, ['proof-projects-header', 'proof-project-cards', 'proof-project-writing']), `${label}: the project cards, then the project writing`);
	const [cards, writing] = state.boxes;
	check(Math.abs(writing.top - cards.bottom) < 0.5, `${label}: the writing starts where the cards end`);
	check(noOpenToWork(state.openToWork), `${label}: no part of the homepage's Open to Work section, though its copy is saved`);
	check(!state.overflow, `${label}: no horizontal overflow`);
};

try {
	for (const width of [1365, 768, 430, 390, 360]) {
		const context = await browser.newContext({ viewport: { width, height: 900 } });
		const page = await context.newPage();
		const errors = [];
		page.on('pageerror', error => errors.push(error.message));
		const visit = async route => {
			const response = await page.goto(new URL(route, base).href, { waitUntil: 'networkidle' });
			assert.equal(response.status(), 200, `${route} must return 200`);
			assert.equal(response.headers()['x-proof-disposable-test-site'], '1', 'Disposable fixture marker required.');
		};
		const menu = page.locator('.proof-menu-toggle');
		const nav = page.locator('.proof-primary-nav');
		const searchToggle = page.locator('.proof-nav-search-link');
		const panel = page.locator('.proof-search-panel');
		const input = panel.locator('.search-field');
		const focused = locator => locator.evaluate(element => element === document.activeElement);
		const openMenu = async () => {
			await menu.focus();
			await page.keyboard.press('Enter');
			assert.equal(await menu.getAttribute('aria-expanded'), 'true');
		};
		const keyboardSearch = async () => {
			await openMenu();
			for (let count = 0; count < 40 && !await focused(searchToggle); count++) {
				await page.keyboard.press('Tab');
			}
			assert.ok(await focused(searchToggle), 'Search is keyboard reachable.');
			await page.keyboard.press('Enter');
		};

		// The same disclosure checks run on Projects and, since 2.0.23, on an article.
		const articleRoute = process.env.PROOF_TEST_ARTICLE_PATH || '/browser-article/';
		for (const [route, label, clickAway] of [['/projects/', `${width}`, '#proof-project-writing-heading'], [articleRoute, `${width} article`, 'main h2.wp-block-heading']]) {
			await visit(route);
			await openMenu();
			await page.keyboard.press('Tab');
			check(await focused(nav.locator('a').first()), `${label}: Tab enters the first menu link`);
			await page.keyboard.press('Escape');
			check(await focused(menu) && await menu.getAttribute('aria-expanded') === 'false' && !await nav.isVisible(), `${label}: menu Escape restores visible Menu focus and closes disclosure`);
			await page.keyboard.press('Tab');
			check(!await focused(menu) && await page.evaluate(() => !document.querySelector('.proof-primary-nav').contains(document.activeElement)), `${label}: next Tab advances beyond the closed menu`);

			await openMenu();
			let leftNav = false;
			for (let count = 0; count < 40; count++) {
				await page.keyboard.press('Tab');
				if (await page.evaluate(() => !document.querySelector('.proof-primary-nav').contains(document.activeElement))) {
					leftNav = true;
					break;
				}
			}
			check(leftNav && await menu.getAttribute('aria-expanded') === 'true', `${label}: Tab leaves open menu without a focus trap`);
			await page.keyboard.press('Escape');

			await keyboardSearch();
			await page.waitForFunction(() => document.activeElement === document.querySelector('.proof-search-panel .search-field'));
			check(await focused(input) && await searchToggle.getAttribute('aria-expanded') === 'true' && await menu.getAttribute('aria-expanded') === 'false', `${label}: search autofocus and both expanded states are correct`);
			await page.keyboard.press('Escape');
			check(await focused(menu) && !await panel.isVisible() && await searchToggle.getAttribute('aria-expanded') === 'false', `${label}: search Escape returns to visible Menu control`);

			await keyboardSearch();
			await page.keyboard.press('Escape');
			await page.waitForTimeout(80); // Exceeds the 30 ms autofocus timer being tested.
			check(await focused(menu) && !await panel.isVisible(), `${label}: rapid Escape cancels pending search autofocus`);

			await keyboardSearch();
			await page.waitForFunction(() => document.activeElement === document.querySelector('.proof-search-panel .search-field'));
			await page.keyboard.press('Tab');
			check(await panel.locator('.search-submit').evaluate(element => element === document.activeElement), `${label}: search Tab reaches submit`);
			await page.keyboard.press('Tab');
			check(await page.evaluate(() => !document.querySelector('.proof-search-panel').contains(document.activeElement)), `${label}: search Tab continues into page without trapping`);
			await menu.click();
			check(await nav.isVisible() && !await panel.isVisible() && await searchToggle.getAttribute('aria-expanded') === 'false', `${label}: opening menu closes search`);
			await menu.click();
			check(!await nav.isVisible() && await menu.getAttribute('aria-expanded') === 'false', `${label}: menu toggles closed`);

			await openMenu();
			await page.keyboard.press('Tab');
			await page.locator(clickAway).click();
			check(!await nav.isVisible() && !await focused(menu), `${label}: menu click-away closes without forcing Menu focus`);
			await keyboardSearch();
			await page.waitForFunction(() => document.activeElement === document.querySelector('.proof-search-panel .search-field'));
			await page.locator(clickAway).click();
			check(!await panel.isVisible() && !await focused(menu), `${label}: search click-away closes without forcing Menu focus`);
			const mainLink = page.locator('main a:visible').first();
			await mainLink.focus();
			await page.keyboard.press('Escape');
			check(await focused(mainLink), `${label}: unrelated Escape preserves focus`);
		}

		for (const [name, route] of [['home', '/'], ['projects', '/projects/'], ['article', process.env.PROOF_TEST_ARTICLE_PATH || '/browser-article/'], ['the-work', '/the-work/']]) {
			await visit(route);
			const size = await page.evaluate(() => ({
				viewport: window.innerWidth, document: document.documentElement.scrollWidth, body: document.body.scrollWidth,
				url: location.href, heading: document.querySelector('main h1')?.textContent.trim(),
				overflow: [...document.querySelectorAll('body *')].filter(element => {
					const box = element.getBoundingClientRect();
					return box.width > 0 && box.right > innerWidth + 1;
				}).slice(0, 12).map(element => ({ tag: element.tagName, class: element.className, right: element.getBoundingClientRect().right })),
			}));
			results.pages.push({ width, route, ...size });
			if (output) await page.screenshot({ path: path.join(output, `${name}-${width}.png`), fullPage: true });
			check(new URL(page.url()).pathname === route, `${width}: ${name} stays on its intended route`);
			if (name === 'article') {
				check((await page.locator('main h1').textContent()).trim() === 'Browser Acceptance Article' && await page.locator('main pre.wp-block-code').count() === 1, `${width}: the actual article template and Gutenberg code block render`);
			}
			check(size.document <= size.viewport && size.body <= size.viewport, `${width}: ${name} has no horizontal overflow`);
			// 2.0.23: rem body text still renders 18px (17px at 640px and below) at the
			// default 16px root, nothing requests the unloaded 800 weight, and footers
			// stay compact at 720px and below without the homepage's critical CSS.
			const type = await page.evaluate(() => ({
				body: getComputedStyle(document.body).fontSize,
				heavy: [...document.querySelectorAll('body, body *')].filter(element => getComputedStyle(element).fontWeight === '800').length,
				footer: getComputedStyle(document.querySelector('.proof-footer')).paddingTop,
			}));
			check(type.body === (width <= 640 ? '17px' : '18px'), `${width}: ${name} body text renders at ${type.body}`);
			check(type.heavy === 0, `${width}: ${name} requests no 800 font weight`);
			check(type.footer === (width <= 720 ? '26.4px' : '32px'), `${width}: ${name} footer top padding is ${type.footer}`);
			if (name === 'projects') {
				const intro = await page.locator('.proof-archive-description').first().evaluate(element => {
					const probe = document.createElement('span');
					probe.style.cssText = 'position:absolute;visibility:hidden;width:62ch';
					element.append(probe);
					const measure = probe.getBoundingClientRect().width;
					probe.remove();
					const box = element.getBoundingClientRect();
					return { width: box.width, right: box.right, measure, column: element.parentElement.getBoundingClientRect().width };
				});
				check(width > 640 ? Math.abs(intro.width - Math.min(intro.measure, intro.column)) < 1 : intro.width <= intro.column + 0.5 && intro.right <= width, `${width}: Projects introduction keeps a readable measure inside its column`);
				if (output && width === 1365) await page.locator('.proof-projects-header').first().screenshot({ path: path.join(output, 'projects-intro-1365.png') });
				// 2.2.0: Live and Source links. 2.9.3: no Open to Work on page one.
				checkProjects(await projectsState(page), `${width}: Projects`);
				for (const [title, links] of projectCards) {
					for (const [text] of links) {
						const link = page.locator('.proof-project-cards').getByRole('link', { name: `${text}: ${title}`, exact: true });
						check(await link.count() === 1 && (await link.textContent()).trim() === text, `${width}: Projects ${title} ${text} link's accessible name adds the project title`);
					}
				}
			}
			if (name === 'home') {
				// 2.2.0: two equal hero buttons, Build / Write, and Open to Work as in 2.1.0.
				await page.mouse.move(0, 0);
				checkHome(await homeState(page), width, `${width}`);
				for (const [title, links] of projectCards.slice(0, 3)) {
					for (const [text] of links) {
						const link = page.locator('.proof-identity-build-write').getByRole('link', { name: `${text}: ${title}`, exact: true });
						check(await link.count() === 1 && (await link.textContent()).trim() === text, `${width}: ${title} ${text} link's accessible name adds the project title`);
					}
				}
				check(equal(await page.evaluate(openToWorkStyle), openToWork210[width]), `${width}: homepage Open to Work keeps its 2.1.0 computed styles and link layout`);
				if (output) await page.locator('.proof-identity-build-write').screenshot({ path: path.join(output, `build-write-${width}.png`) });
				const books = page.locator('.proof-identity-book-card');
				check(await books.count() === 4, `${width}: all four Published Books cards render`);
				const titles = await books.locator('h3').allTextContents();
				check(JSON.stringify(titles) === JSON.stringify(['The PERIOD Code', 'How to Rebuild Yourself', 'The Discipline Loop', 'The Disciplined Operator']), `${width}: exact four-book order`);
				await books.last().scrollIntoViewIfNeeded();
				await page.waitForFunction(() => [...document.querySelectorAll('.proof-identity-book-card img')].length === 4 && [...document.querySelectorAll('.proof-identity-book-card img')].every(img => img.complete && img.naturalWidth > 0));
				check(await books.locator('img').evaluateAll(images => images.every(img => img.complete && img.naturalWidth > 0)), `${width}: all four covers load`);
				const geometry = await books.evaluateAll(cards => cards.map(card => {
					const b=card.getBoundingClientRect(), title=card.querySelector('h3'), t=title.getBoundingClientRect(), s=getComputedStyle(card);
					return { x:b.x, y:b.y, width:b.width, padding:s.padding, gap:s.gap, titleFits:title.scrollWidth <= title.clientWidth && t.right <= b.right };
				}));
				check(geometry.every(card => card.titleFits && card.padding === geometry[0].padding && card.gap === geometry[0].gap && Math.abs(card.width - geometry[0].width) < 1), `${width}: readable titles and consistent card spacing`);
				check(width > 760 ? geometry[0].y === geometry[1].y && geometry[2].y === geometry[3].y && geometry[2].y > geometry[0].y : geometry.every((card, i) => i === 0 || card.y > geometry[i-1].y), `${width}: preserved two-column desktop and single-column mobile layout`);
				const catalog=page.getByRole('link', {name:'View All Books',exact:true});
				check(await catalog.getAttribute('href') === new URL('/books/',base).href, `${width}: catalog destination preserved`);
				await catalog.focus();
				for (let i=0;i<4;i++) {
					await page.keyboard.press('Tab');
					check(await books.nth(i).locator('a').evaluate(el => el === document.activeElement), `${width}: Tab reaches book ${i+1} in order`);
				}
				if (output) await page.locator('.proof-identity-books').screenshot({path:path.join(output,`books-${width}.png`)});
				const accessibility = await context.newCDPSession(page);
				const { nodes } = await accessibility.send('Accessibility.getFullAXTree');
				await accessibility.detach();
				for (let index = 0; index < 4; index++) {
					const book = books.nth(index);
					const title = (await book.locator('h3').textContent()).trim();
					const link = book.getByRole('link', { name: `Explore Book: ${title}`, exact: true });
					check(await link.count() === 1 && (await link.textContent()).trim() === 'Explore Book', `${width}: ${title} accessible name contains its visible label`);
					check(nodes.some(node => node.role?.value === 'link' && node.name?.value === `Explore Book: ${title}`), `${width}: Chromium accessibility tree reports the complete ${title} link name`);
					const expectedPath = ['/period-code/', '/how-to-rebuild-yourself/', '/discipline-loop/', '/disciplined-operator/'][index];
					check(await link.getAttribute('href') === new URL(expectedPath, base).href, `${width}: ${title} retains its fixture book destination`);
					await link.focus();
					check(await focused(link), `${width}: ${title} link is focusable`);
					await Promise.all([
						page.waitForURL(new URL(expectedPath, base).href),
						page.keyboard.press('Enter'),
					]);
					check(page.url() === new URL(expectedPath, base).href, `${width}: ${title} activates with Enter`);
					await visit('/');
				}
				// Since 2.2.0 Latest Writing is the second column of Build / Write, above Start Here.
				const order = await page.locator('.proof-identity-section > .proof-identity-section-heading > h2').allTextContents();
				check(equal(order, ['What I’m Building', 'Latest Writing', 'Start Here', 'Published Books', 'Website Repair and Upkeep']), `${width}: section order What I’m Building, Latest Writing, Start Here, Published Books, Website Repair and Upkeep`);
				// 2.1.0: the homepage shows the masthead by default, above the identity hub.
				const top = await page.evaluate(() => {
					const masthead = document.querySelector('.proof-masthead'), hub = document.querySelector('.proof-identity-home');
					return {
						masthead: !!masthead && masthead.getClientRects().length > 0,
						hubBelow: !!masthead && !!hub && hub.getBoundingClientRect().top >= masthead.getBoundingClientRect().bottom - 0.5,
						hidden: ['proof-front-nav-minimal', 'proof-front-header-hidden'].some(name => document.body.classList.contains(name)),
					};
				});
				check(top.masthead && top.hubBelow && !top.hidden, `${width}: homepage masthead shown above the identity hub`);
			}
			if (name === 'the-work') {
				// 2.1.0: Browse All Writing sits between Start Here and the problem routes,
				// uses their card grid, and lists every category with published posts
				// except Projects, most posts first, then by name.
				const index = await page.evaluate(() => {
					const section = document.querySelector('.proof-work-browse');
					const grid = selector => document.querySelector(selector) && getComputedStyle(document.querySelector(selector)).gridTemplateColumns;
					return {
						sections: [...document.querySelectorAll('.proof-work-page > section')].map(element => element.classList[0]),
						heading: section?.querySelector(':scope > .proof-section-heading > h2')?.textContent.trim(),
						cards: [...(section?.querySelectorAll('.proof-route-card') ?? [])].map(card => [card.querySelector('h3 > a')?.textContent.trim(), card.querySelector('.proof-work-browse-count')?.textContent.trim(), card.querySelector('h3 > a')?.getAttribute('href')]),
						columns: [grid('.proof-work-browse .proof-route-grid'), grid('.proof-home-problems .proof-route-grid')],
					};
				});
				const start = index.sections.indexOf('proof-work-start-here');
				check(start >= 0 && index.sections[start + 1] === 'proof-work-browse' && index.sections[start + 2] === 'proof-home-problems', `${width}: Browse All Writing follows Start Here and precedes the problem routes`);
				check(index.heading === 'Browse All Writing', `${width}: Browse All Writing has its h2 heading`);
				check(JSON.stringify(index.cards) === JSON.stringify(writingIndex), `${width}: Browse All Writing lists categories with published posts and their counts, most first, then by name`);
				check(!index.cards.some(([category]) => ['Projects', 'Empty fixture category'].includes(category)), `${width}: Browse All Writing leaves out Projects and the empty category`);
				check(index.columns[0] && index.columns[0] === index.columns[1], `${width}: Browse All Writing uses the problem routes' card grid (${index.columns[0]})`);
			}
		}
		check(errors.length === 0, `${width}: no browser JavaScript exceptions`);
		await context.close();
	}

	// 2.1.0: the fixture's default primary menu has 23 items with submenus, like the
	// live menu before 2.1.0; the proof_fixture_menu cookie selects the planned
	// five-link flat menu instead. A flat menu shows inline above 640px when its
	// links and Search fit on one line beside the site title; otherwise, and for
	// any menu with submenus, the Menu button disclosure is used.
	const article = new URL(process.env.PROOF_TEST_ARTICLE_PATH || '/browser-article/', base).href;
	const flatLinks = [['Writing', '/the-work/'], ['Books & Frameworks', '/books/'], ['Projects', '/projects/'], ['About', '/about/'], ['Work With Jim', '/work-with-jim/']].map(([text, route]) => [text, new URL(route, base).href]);
	const nestedTexts = ['Home', 'Start Here', 'The Work', 'Articles', 'Notes', 'Recovery Standards', 'Discipline Dispatch', 'Recovery Beyond AA', 'Law Enforcement & Corrections', 'Books', 'The PERIOD Code', 'How to Rebuild Yourself', 'The Discipline Loop', 'The Disciplined Operator', 'Projects', 'Project Notes', 'Proof Theme', 'About', 'Résumé', 'Contact', 'Work With Jim', 'Subscribe', 'Microblog'];
	const searchLink = ['Search', new URL('/?s=', base).href];
	const menuContext = async (menu, options) => {
		const context = await browser.newContext(options);
		if (menu === 'flat') await context.addCookies([{ name: 'proof_fixture_menu', value: 'flat', url: base.href }]);
		return context;
	};
	const open = async (page, route, waitUntil = 'networkidle') => {
		const response = await page.goto(new URL(route, base).href, { waitUntil });
		assert.equal(response.status(), 200, `${route} must return 200`);
		assert.equal(response.headers()['x-proof-disposable-test-site'], '1', 'Disposable fixture marker required.');
	};
	const header = page => page.evaluate(() => {
		const shown = element => !!element && element.getClientRects().length > 0 && getComputedStyle(element).visibility !== 'hidden';
		const box = element => element.getBoundingClientRect();
		const masthead = document.querySelector('.proof-masthead'), nav = document.querySelector('.proof-primary-nav');
		const items = [...nav.querySelectorAll('.proof-primary-menu > li > a, .proof-nav-search-link')].filter(shown);
		const middles = items.map(element => box(element).top + box(element).height / 2);
		const baselines = items.map(element => {
			const probe = document.createElement('span');
			probe.style.cssText = 'display:inline-block;width:0;height:0;vertical-align:baseline';
			element.append(probe);
			const baseline = probe.getBoundingClientRect().top;
			probe.remove();
			return baseline;
		});
		const n = box(nav), title = document.querySelector('main h1');
		return {
			inline: masthead.classList.contains('is-inline'),
			menuButton: shown(document.querySelector('.proof-menu-toggle')),
			nav: shown(nav),
			position: getComputedStyle(nav).position,
			items: items.map(element => element.textContent.trim()),
			// Each link on one line, and every link and Search on the same line and baseline.
			oneLine: items.every(element => element.getClientRects().length === 1) && middles.every(middle => Math.abs(middle - middles[0]) < 1) && baselines.every(baseline => Math.abs(baseline - baselines[0]) < 0.5),
			besideTitle: n.left >= box(document.querySelector('.proof-branding')).right + 0.5 && n.right <= box(document.querySelector('.proof-masthead-inner')).right + 0.5,
			inMasthead: n.top >= box(masthead).top && n.bottom <= box(masthead).bottom,
			titleBelow: !!title && box(title).top >= box(masthead).bottom,
			overflow: document.documentElement.scrollWidth > innerWidth,
		};
	});
	const inlineText = JSON.stringify([...flatLinks.map(([text]) => text), 'Search']);
	const isInline = state => state.inline && !state.menuButton && state.nav && state.position === 'static' && JSON.stringify(state.items) === inlineText && state.oneLine && state.besideTitle && state.inMasthead && state.titleBelow;
	const isDisclosure = state => !state.inline && state.menuButton && !state.nav && state.titleBelow;
	for (const menu of ['nested', 'flat']) {
		for (const width of [1365, 1024, 768, 430, 390, 360]) {
			const context = await menuContext(menu, { viewport: { width, height: 900 } });
			const page = await context.newPage();
			await open(page, article);
			const state = await header(page);
			const label = `${width} ${menu} menu`;
			if (menu === 'flat' && width >= 1024) {
				check(isInline(state), `${label}: five links and Search inline on one line beside the site title, without the Menu button`);
			} else if (menu === 'flat' && width > 640) {
				// The links show inline only where they fit; never wrapped or overlapping.
				check(state.inline ? isInline(state) : isDisclosure(state), `${label}: ${state.inline ? 'inline on one line beside the site title' : 'Menu button where the links do not fit'}`);
			} else {
				check(isDisclosure(state), `${label}: Menu button with the menu closed`);
			}
			check(!state.overflow, `${label}: no horizontal overflow`);
			if (output && [1365, 1024, 768, 390].includes(width)) await page.screenshot({ path: path.join(output, `article-${menu}-${width}.png`) });
			await context.close();
		}
	}

	// The inline Search button opens the existing search panel with the same focus
	// rules: Escape closes it and returns focus to Search, a click elsewhere closes it.
	for (const width of [1365, 1024]) {
		const context = await menuContext('flat', { viewport: { width, height: 900 } });
		const page = await context.newPage();
		const errors = [];
		page.on('pageerror', error => errors.push(error.message));
		await open(page, article);
		const label = `${width} inline`;
		const menuToggle = page.locator('.proof-menu-toggle');
		const searchToggle = page.locator('.proof-nav-search-link');
		const panel = page.locator('.proof-search-panel');
		const focused = locator => locator.evaluate(element => element === document.activeElement);
		const fieldFocused = () => page.waitForFunction(() => document.activeElement === document.querySelector('.proof-search-panel .search-field'));
		await page.locator('.proof-site-title a').focus();
		const order = [];
		for (let count = 0; count < 6; count++) {
			await page.keyboard.press('Tab');
			order.push(await page.evaluate(() => document.activeElement.textContent.trim()));
		}
		check(JSON.stringify(order) === inlineText, `${label}: Tab moves from the site title through the five links to Search`);
		await page.keyboard.press('Enter');
		await fieldFocused();
		const placed = await page.evaluate(() => {
			const panel = document.querySelector('.proof-search-panel').getBoundingClientRect(), nav = document.querySelector('.proof-primary-nav').getBoundingClientRect();
			return panel.left >= 0 && panel.right <= innerWidth && panel.top >= nav.bottom;
		});
		check(await panel.isVisible() && await searchToggle.getAttribute('aria-expanded') === 'true' && placed, `${label}: Search opens the search panel below the links and focuses its field`);
		await page.keyboard.press('Escape');
		check(!await panel.isVisible() && await searchToggle.getAttribute('aria-expanded') === 'false' && await focused(searchToggle), `${label}: Escape closes search and returns focus to the Search button`);
		await page.keyboard.press('Enter');
		await page.keyboard.press('Escape');
		await page.waitForTimeout(80); // Exceeds the 30 ms autofocus timer being tested.
		check(!await panel.isVisible() && await focused(searchToggle), `${label}: rapid Escape cancels pending search autofocus`);
		await searchToggle.click();
		await fieldFocused();
		await page.keyboard.press('Tab');
		check(await panel.locator('.search-submit').evaluate(element => element === document.activeElement), `${label}: search Tab reaches submit`);
		await page.keyboard.press('Tab');
		check(await page.evaluate(() => !document.querySelector('.proof-search-panel').contains(document.activeElement)), `${label}: search Tab continues into the page without trapping`);
		await searchToggle.click();
		check(!await panel.isVisible() && await searchToggle.getAttribute('aria-expanded') === 'false', `${label}: Search toggles closed`);
		await searchToggle.click();
		await fieldFocused();
		await page.locator('main h2.wp-block-heading').click();
		check(!await panel.isVisible() && !await focused(searchToggle), `${label}: search click-away closes without forcing focus`);
		const mainLink = page.locator('main a:visible').first();
		await mainLink.focus();
		await page.keyboard.press('Escape');
		check(await focused(mainLink), `${label}: unrelated Escape preserves focus`);
		// Narrowing the window brings back the Menu button; focus in the links moves to it.
		await page.locator('.proof-primary-menu a').nth(2).focus();
		await page.setViewportSize({ width: 700, height: 900 });
		await page.waitForFunction(() => !document.querySelector('.proof-masthead').classList.contains('is-inline'));
		check(isDisclosure(await header(page)) && await focused(menuToggle), `${label}: at 700 pixels the Menu button returns and takes focus from the hidden links`);
		await menuToggle.click();
		check((await header(page)).nav && await menuToggle.getAttribute('aria-expanded') === 'true', `${label}: at 700 pixels Menu opens the flat menu`);
		await page.setViewportSize({ width, height: 900 });
		await page.waitForFunction(() => document.querySelector('.proof-masthead').classList.contains('is-inline'));
		check(isInline(await header(page)) && await menuToggle.getAttribute('aria-expanded') === 'false', `${label}: widening again restores the inline links with the disclosure closed`);
		check(errors.length === 0, `${label}: no browser JavaScript exceptions`);
		await context.close();
	}

	// WordPress marks the current page's menu item; it is underlined in the rule color.
	const marked = page => page.evaluate(() => {
		const probe = document.createElement('span');
		probe.style.color = 'var(--proof-rule)';
		document.body.append(probe);
		const rule = getComputedStyle(probe).color;
		probe.remove();
		return [...document.querySelectorAll('.proof-primary-nav a')].filter(link => link.getClientRects().length).map(link => {
			const style = getComputedStyle(link);
			return [link.textContent.trim(), link.getAttribute('aria-current'), link.parentElement.classList.contains('current-menu-item'), style.textDecorationLine, style.textDecorationColor === rule];
		}).filter(([, current, item, line]) => current || item || line !== 'none');
	});
	for (const [menu, width, route, item, javaScriptEnabled] of [
		['flat', 1365, '/projects/', 'Projects', true], ['flat', 1365, '/the-work/', 'Writing', true], ['flat', 1024, '/books/', 'Books & Frameworks', true],
		['nested', 1365, '/projects/', 'Projects', true], ['nested', 390, '/the-work/', 'The Work', true],
		['flat', 1365, '/projects/', 'Projects', false], ['nested', 390, '/projects/', 'Projects', false],
	]) {
		const context = await menuContext(menu, { viewport: { width, height: 900 }, javaScriptEnabled });
		const page = await context.newPage();
		await open(page, route, javaScriptEnabled ? 'networkidle' : 'load');
		if (javaScriptEnabled && menu === 'nested') await page.locator('.proof-menu-toggle').click();
		const label = `${width} ${menu} menu${javaScriptEnabled ? '' : ' without JavaScript'} on ${route}`;
		check(JSON.stringify(await marked(page)) === JSON.stringify([[item, 'page', true, 'underline', true]]), `${label}: only ${item} is marked current, underlined in the rule color`);
		if (output && width === 1365 && menu === 'flat' && javaScriptEnabled && route === '/projects/') await page.screenshot({ path: path.join(output, 'projects-flat-1365.png') });
		await context.close();
	}

	// 2.0.23: without JavaScript, and when navigation.js fails to load, the menu is a
	// row of links in the masthead's normal flow that covers nothing. Since 2.1.0
	// the flat menu is checked as well as the nested default.
	const masthead = page => page.evaluate(() => {
		const box = selector => {
			const element = document.querySelector(selector);
			return element && element.getClientRects().length ? element.getBoundingClientRect().toJSON() : null;
		};
		const shown = selector => {
			const element = document.querySelector(selector);
			return !!element && element.getClientRects().length > 0 && getComputedStyle(element).visibility !== 'hidden';
		};
		const overlaps = (a, b) => !!a && !!b && Math.min(a.right, b.right) - Math.max(a.left, b.left) > 0.5 && Math.min(a.bottom, b.bottom) - Math.max(a.top, b.top) > 0.5;
		const nav = box('.proof-primary-nav'), header = box('.proof-masthead'), title = box('main h1'), paragraph = box('.proof-entry-content > p'), branding = box('.proof-branding');
		return {
			js: document.documentElement.classList.contains('js'),
			position: getComputedStyle(document.querySelector('.proof-primary-nav')).position,
			inMasthead: !!nav && !!header && nav.bottom <= header.bottom + 0.5,
			titleBelowMasthead: !!title && !!header && title.top >= header.bottom,
			coversTitle: overlaps(nav, title) || overlaps(nav, branding),
			coversParagraph: overlaps(nav, paragraph),
			controls: ['.proof-menu-toggle', '.proof-nav-search-link'].filter(shown),
			links: [...document.querySelectorAll('.proof-primary-nav a')].filter(link => link.getClientRects().length).map(link => [link.textContent.trim(), link.href]),
			overflow: document.documentElement.scrollWidth > innerWidth,
		};
	});
	for (const menu of ['nested', 'flat']) {
		for (const width of [1365, 390]) {
			const name = menu === 'flat' ? `${width} flat menu` : `${width}`;
			for (const mode of ['nojs', 'jsfail']) {
				const context = await menuContext(menu, { viewport: { width, height: 900 }, javaScriptEnabled: mode === 'jsfail' });
				const page = await context.newPage();
				if (mode === 'jsfail') await page.route(/\/assets\/js\/navigation\.js/, route => route.abort());
				await open(page, article, 'load');
				const layout = await masthead(page);
				check(!layout.js, `${name} ${mode}: no js class`);
				check(layout.position === 'static' && layout.inMasthead && layout.titleBelowMasthead, `${name} ${mode}: menu sits in the masthead's normal flow`);
				check(!layout.coversTitle && !layout.coversParagraph, `${name} ${mode}: menu covers neither the site title, the article title nor the first paragraph`);
				check(layout.controls.length === 0, `${name} ${mode}: JavaScript-only Menu and Search buttons are hidden`);
				const links = menu === 'flat' ? JSON.stringify(layout.links) === JSON.stringify([...flatLinks, searchLink])
					: JSON.stringify(layout.links.map(([text]) => text)) === JSON.stringify([...nestedTexts, 'Search']) && layout.links.at(-1)[1] === searchLink[1];
				check(links, `${name} ${mode}: menu links and a plain Search link are visible`);
				check(!layout.overflow, `${name} ${mode}: no horizontal overflow`);
				if (output) await page.screenshot({ path: path.join(output, `article-${mode}${menu === 'flat' ? '-flat' : ''}-${width}.png`) });
				await context.close();
			}
		}
	}
	// With JavaScript, the nested menu's closed state and overlay are unchanged.
	for (const width of [1365, 390]) {
		const context = await browser.newContext({ viewport: { width, height: 900 } });
		const page = await context.newPage();
		await open(page, article);
		const closed = await masthead(page);
		check(closed.js && closed.position === 'absolute' && closed.links.length === 0 && JSON.stringify(closed.controls) === JSON.stringify(['.proof-menu-toggle']), `${width} js: menu starts closed behind the Menu button`);
		if (output) await page.screenshot({ path: path.join(output, `article-js-${width}.png`) });
		await page.locator('.proof-menu-toggle').click();
		const opened = await masthead(page);
		check(opened.position === 'absolute' && JSON.stringify(opened.links.map(([text]) => text)) === JSON.stringify(nestedTexts) && opened.inMasthead === false, `${width} js: Menu opens the overlay menu`);
		if (output) await page.screenshot({ path: path.join(output, `article-js-menu-open-${width}.png`) });
		await context.close();
	}

	// 2.1.0: the homepage shows the masthead (checked above) unless
	// proof_identity_hide_front_nav is saved as true; a fixture cookie sets it
	// through the theme-mod filter. The flat menu shows inline on the homepage too.
	for (const width of [1365, 390]) {
		const context = await browser.newContext({ viewport: { width, height: 900 } });
		await context.addCookies([{ name: 'proof_fixture_hide_front_nav', value: '1', url: base.href }]);
		const page = await context.newPage();
		await open(page, '/');
		const hidden = await page.evaluate(() => ({
			masthead: !!document.querySelector('.proof-masthead'),
			classes: ['proof-front-nav-minimal', 'proof-front-header-hidden'].every(name => document.body.classList.contains(name)),
			padding: getComputedStyle(document.querySelector('.proof-identity-home')).paddingTop,
			overflow: document.documentElement.scrollWidth > innerWidth,
		}));
		check(!hidden.masthead && hidden.classes && hidden.padding === (width <= 720 ? '27.2px' : '60px') && !hidden.overflow, `${width}: the saved hide setting removes the homepage masthead and keeps the hub's own top spacing`);
		if (output) await page.screenshot({ path: path.join(output, `home-hidden-${width}.png`), fullPage: true });
		await context.close();
	}
	{
		const context = await menuContext('flat', { viewport: { width: 1365, height: 900 } });
		const page = await context.newPage();
		await open(page, '/');
		check(isInline({ ...await header(page), titleBelow: true }), '1365 flat menu: homepage masthead shows the links inline');
		if (output) await page.screenshot({ path: path.join(output, 'home-flat-1365.png') });
		await context.close();
	}

	// 2.2.0: the breakpoints on either side. The hero buttons sit side by side
	// above 640 pixels; Build / Write has two columns above 880 pixels.
	for (const width of [881, 880, 641, 640]) {
		const context = await browser.newContext({ viewport: { width, height: 900 } });
		const page = await context.newPage();
		await open(page, '/');
		checkHome(await homeState(page), width, `${width} breakpoint`);
		if (output) await page.screenshot({ path: path.join(output, `home-breakpoint-${width}.png`) });
		await context.close();
	}

	// 2.2.0: without JavaScript the homepage and Projects page show the same
	// content in the same layout; their CSS needs no script.
	for (const width of [1365, 390]) {
		const context = await browser.newContext({ viewport: { width, height: 900 }, javaScriptEnabled: false });
		const page = await context.newPage();
		await open(page, '/', 'load');
		const home = await homeState(page);
		check(!home.js, `${width} homepage without JavaScript: no js class`);
		checkHome(home, width, `${width} homepage without JavaScript`);
		check(equal(await page.evaluate(openToWorkStyle), openToWork210[width]), `${width} homepage without JavaScript: Open to Work keeps its 2.1.0 computed styles and link layout`);
		if (output) await page.screenshot({ path: path.join(output, `home-nojs-${width}.png`), fullPage: true });
		await open(page, '/projects/', 'load');
		const projects = await projectsState(page);
		check(!projects.js, `${width} Projects without JavaScript: no js class`);
		checkProjects(projects, `${width} Projects without JavaScript`);
		if (output) await page.screenshot({ path: path.join(output, `projects-nojs-${width}.png`), fullPage: true });
		await context.close();
	}

	// 2.2.0: a Build / Write column with nothing to show is left out and the other
	// spans the section; with neither, Start Here follows the hero. Fixture cookies
	// hide every project card or empty the homepage's post queries.
	for (const width of [1365, 390]) {
		for (const [name, cookies, columns] of [
			['no-projects', ['proof_fixture_no_projects'], ['proof-identity-section proof-identity-latest-work']],
			['no-posts', ['proof_fixture_no_posts'], ['proof-identity-section proof-identity-building']],
			['no-build-write', ['proof_fixture_no_projects', 'proof_fixture_no_posts'], []],
		]) {
			const context = await browser.newContext({ viewport: { width, height: 900 } });
			await context.addCookies(cookies.map(cookie => ({ name: cookie, value: '1', url: base.href })));
			const page = await context.newPage();
			await open(page, '/');
			const state = await homeState(page);
			const label = `${width} ${name}`;
			if (columns.length) {
				check(equal(state.columns.map(column => column.className), columns) && Math.abs(state.columns[0].width - state.section.width) < 0.5 && Math.abs(state.columns[0].left - state.section.left) < 0.5, `${label}: only ${columns[0].includes('building') ? 'What I’m Building' : 'Latest Writing'} renders, across the section`);
				check(equal(state.sections.slice(0, 3), ['hero', 'build-write', 'start-here']), `${label}: Build / Write still follows the hero`);
			} else {
				check(state.section === null && equal(state.sections.slice(0, 2), ['hero', 'start-here']), `${label}: no Build / Write section; Start Here follows the hero`);
			}
			check(!state.overflow, `${label}: no horizontal overflow`);
			if (output) await page.screenshot({ path: path.join(output, `home-${name}-${width}.png`), fullPage: true });
			await context.close();
		}
	}

	// 2.3.0: one shared item for every place to go and everything to read, on
	// every page type that uses it, at 1365 and 390 pixels, with and without
	// JavaScript. A single-destination item's title is its only link, stretched
	// over the item and marked with an arrow: the whole item is clickable, hover
	// and keyboard focus underline the title, and keyboard focus rings the item.
	// A multi-link item has a plain title and keeps every link in the project
	// card link row. Grids stay grids, lists stay single columns.
	const sharedPages = [
		['home', '/', 200], ['the-work', '/the-work/', 200], ['projects', '/projects/', 200], ['category', '/category/articles/', 200],
		['not-found', '/proof-missing-browser-page/', 404], ['search-empty', '/?s=proof-no-match-browser', 200], ['series', '/recovery-standards-fixture-2/', 200],
		// 2.4.0: a Build Notes archive and an ordinary tag archive.
		['build-notes', '/tag/fixture-build-notes/', 200], ['ordinary-tag', '/tag/fixture-ordinary-tag/', 200],
	];
	// 2.4.0: the posts each fixture tag archive lists, newest first.
	const tagPosts = { 'build-notes': ['Project fixture 2', 'Project fixture 5', 'Project fixture 9'], 'ordinary-tag': ['Articles fixture 1', 'Notes fixture 2'] };
	// Each pattern's own class, and the variant and link model it became.
	const sharedPatterns = {
		'proof-route-card': 'card destination', 'proof-start-card': 'card destination', 'proof-pillar-card': 'card links', 'proof-feed-item': 'card destination',
		'proof-project-card': 'card links', 'proof-identity-project-item': 'list links', 'proof-identity-destination-item': 'list destination',
		'proof-identity-latest-item': 'list destination', 'proof-series-previous': 'list destination', 'proof-series-next': 'list destination', 'proof-series-all': 'list destination',
	};
	const pillarLinks = [
		['Higher Standards', ['Start Here: Raise Your Standards', 'How to Raise Your Standards in Recovery', 'What Are Recovery Standards?']],
		['Discipline', ['What Discipline Really Is', 'The Discipline Loop', 'The Discipline Dispatch']],
		['Self-Trust', ['How to Rebuild Self-Trust in Recovery', 'Ownership in Recovery', 'Recovery Standard: Self-Trust Is Built']],
		['Identity Rebuild', ['How to Rebuild Your Identity After Addiction', 'Why Life Feels Empty After Early Recovery', 'Identity After Rock Bottom']],
		['Recovery Without Dependency', ['Start Here: What Is Recovery Beyond AA?', 'Recovery Beyond AA', 'False Success and Real Failure']],
	];
	const recoveryRoutes = ['Start Here', 'Articles', 'Recovery Standards', 'Discipline Dispatch', 'Recovery Beyond AA', 'About Jim Lunsford'];
	const sharedState = patterns => {
		const text = element => element ? element.textContent.replace(/\s+/g, ' ').trim() : null;
		const css = (element, pseudo) => getComputedStyle(element, pseudo);
		const box = element => element.getBoundingClientRect();
		const selector = Object.keys(patterns).map(name => `.${name}`).join(', ');
		return {
			js: document.documentElement.classList.contains('js'),
			unshared: [...document.querySelectorAll(selector)].filter(element => !element.classList.contains('proof-item')).map(element => element.className),
			readMore: [...document.querySelectorAll('a')].filter(link => /read more/i.test(link.textContent)).length,
			overflow: document.documentElement.scrollWidth > innerWidth || document.body.scrollWidth > innerWidth,
			grids: [...document.querySelectorAll('.proof-route-grid, .proof-start-grid, .proof-pillar-grid, .proof-project-grid, .proof-post-feed')].filter(grid => grid.querySelector(':scope > .proof-item'))
				.map(grid => [grid.className, css(grid).display, css(grid).gridTemplateColumns.split(' ').length]),
			lists: [...document.querySelectorAll('.proof-item-list')].map(list => [list.className, [...list.children].every(child => child.classList.contains('proof-item') && Math.abs(box(child).left - box(list).left) < 0.5 && Math.abs(box(child).width - box(list).width) < 0.5)]),
			items: [...document.querySelectorAll('.proof-item')].map(item => {
				const own = Object.keys(patterns).find(name => item.classList.contains(name)) ?? null;
				const title = item.querySelector('.proof-item-title');
				const link = title?.querySelector(':scope > a.proof-item-link') ?? null;
				const style = css(item);
				const overlay = link && css(link, '::after');
				return {
					own, kind: ['card', 'list', 'destination', 'links'].filter(name => item.classList.contains(`proof-item--${name}`)).join(' '),
					title: text(title),
					links: [...item.querySelectorAll('a')].map(a => [text(a), a.href, a === link ? 'title' : a.parentElement.classList.contains('proof-project-card-links') ? 'row' : 'other']),
					name: link && (link.getAttribute('aria-label') ?? text(link)),
					titleStyle: title && [css(title).color, css(title).fontWeight, css(title).fontSize],
					linkStyle: link && [css(link).color, css(link).textDecorationLine, css(link).outlineStyle],
					arrow: title && css(title, '::after').content,
					overlay: overlay && [overlay.position, overlay.top, overlay.right, overlay.bottom, overlay.left, link.offsetParent === item],
					rule: [style.borderTopWidth, style.borderTopStyle, style.borderTopColor],
					plain: [style.borderRightStyle, style.borderBottomStyle, style.borderLeftStyle, style.boxShadow, style.backgroundColor, style.borderRadius],
					descriptions: [...item.querySelectorAll('.proof-item-description, .proof-item-description p')].map(element => [css(element).fontSize, css(element).color]),
					meta: [...item.querySelectorAll('.proof-item-meta, .proof-item-label')].map(element => [element.classList.contains('proof-item-label') ? 'label' : 'meta', css(element).fontSize, css(element).color, css(element).textTransform]),
				};
			}),
		};
	};
	// Points inside a single-destination item, away from its title text, that
	// must all reach the title link.
	const sharedHits = () => [...document.querySelectorAll('.proof-item--destination')].map(item => {
		item.scrollIntoView({ block: 'center', behavior: 'instant' });
		const link = item.querySelector('.proof-item-title > a.proof-item-link');
		const { left, top, right, bottom, width, height } = item.getBoundingClientRect();
		const points = [[left + 4, top + 4], [right - 4, top + 4], [left + width / 2, top + height / 2], [left + 4, bottom - 4], [right - 4, bottom - 4]];
		const description = item.querySelector('.proof-item-description, .proof-item-meta, .proof-item-label');
		if (description) {
			const inner = description.getBoundingClientRect();
			points.push([inner.left + inner.width / 2, inner.top + inner.height / 2]);
		}
		return points.every(([x, y]) => {
			const hit = document.elementFromPoint(x, y);
			return !!link && !!hit && (hit === link || link.contains(hit));
		});
	});
	const sharedCaptures = new Set();
	// Instant, centered scrolling. The theme scrolls smoothly unless the reader
	// asks for reduced motion, and an instant scroll also ends a smooth scroll
	// that a focus change started, so the item holds still for the pointer.
	const center = locator => locator.evaluate(element => element.scrollIntoView({ block: 'center', behavior: 'instant' }));
	for (const width of [1365, 390]) {
		for (const javaScriptEnabled of [true, false]) {
			const context = await browser.newContext({ viewport: { width, height: 900 }, javaScriptEnabled });
			const page = await context.newPage();
			const errors = [];
			page.on('pageerror', error => errors.push(error.message));
			const mode = javaScriptEnabled ? '' : ' without JavaScript';
			const go = async (route, status) => {
				const response = await page.goto(new URL(route, base).href, { waitUntil: javaScriptEnabled ? 'networkidle' : 'load' });
				assert.equal(response.status(), status, `${route} must return ${status}`);
				assert.equal(response.headers()['x-proof-disposable-test-site'], '1', 'Disposable fixture marker required.');
			};
			for (const [name, route, status] of sharedPages) {
				const label = `${width} ${name}${mode}`;
				await go(route, status);
				await page.mouse.move(0, 0);
				const state = await page.evaluate(sharedState, sharedPatterns);
				const destinations = state.items.filter(item => item.kind.endsWith('destination'));
				const multi = state.items.filter(item => item.kind.endsWith('links'));
				check(state.js === javaScriptEnabled, `${label}: ${javaScriptEnabled ? 'runs' : 'does not run'} JavaScript`);
				check(state.items.length > 0 && state.unshared.length === 0 && state.items.every(item => item.own && item.kind === sharedPatterns[item.own]), `${label}: every card and list item is a shared item of its pattern's variant${state.unshared.length ? ` (not shared: ${state.unshared.join(', ')})` : ''}`);
				check(state.readMore === 0, `${label}: no Read more link`);
				check(destinations.every(item => equal(item.links.map(([, , where]) => where), ['title']) && item.name === item.title && item.title), `${label}: each of ${destinations.length} single-destination items has one link, its title, named by the title`);
				check(destinations.every(item => item.arrow === '"→"' && equal(item.overlay, ['absolute', '0px', '0px', '0px', '0px', true])), `${label}: each single-destination item has an arrow and its link covers the item`);
				check(multi.every(item => !item.links.some(([, , where]) => where !== 'row') && item.arrow === 'none' && item.overlay === null), `${label}: each of ${multi.length} multi-link items has a plain title, every link in its link row`);
				check(state.items.every(item => equal(item.rule, ['1px', 'solid', 'rgb(215, 215, 207)']) && equal(item.plain, ['none', 'none', 'none', 'none', 'rgba(0, 0, 0, 0)', '0px'])), `${label}: items are set apart by one thin soft rule, with no boxes, shadows or backgrounds`);
				const titleSizes = kind => [...new Set(state.items.filter(item => item.kind.startsWith(kind)).map(item => item.titleStyle[2]))];
				const oneSize = (kind, size) => titleSizes(kind).every(value => value === size);
				check(state.items.every(item => item.titleStyle[0] === 'rgb(23, 23, 23)' && item.titleStyle[1] === '700' && (!item.linkStyle || (item.linkStyle[0] === 'rgb(23, 23, 23)' && item.linkStyle[1] === 'none'))), `${label}: titles in the text color at 700, never blue, not underlined at rest`);
				check(oneSize('card', width > 640 ? '26.4px' : '19.2px') && oneSize('list', '16.48px'), `${label}: one title size per variant (cards ${titleSizes('card').join(', ') || 'none'}, rows ${titleSizes('list').join(', ') || 'none'})`);
				check(state.items.every(item => item.descriptions.every(value => equal(value, ['16px', 'rgb(74, 74, 74)'])) && item.meta.every(([kind, size, color, transform]) => size === '13px' && color === 'rgb(100, 100, 100)' && (kind === 'meta' || transform === 'uppercase'))), `${label}: descriptions in the secondary color at 16px; meta small and muted, labels uppercase`);
				check(state.grids.every(([, display, columns]) => display === 'grid' && columns === (width > 920 ? 2 : 1)) && state.lists.every(([, single]) => single), `${label}: ${state.grids.length} grids in ${width > 920 ? 'two columns' : 'one column'}, ${state.lists.length} lists in a single column`);
				check(!state.overflow, `${label}: no horizontal overflow`);
				check((await page.evaluate(sharedHits)).every(Boolean), `${label}: every point of each single-destination item reaches its link`);

				// Page by page: the items each page should show.
				const own = className => state.items.filter(item => item.own === className);
				if (name === 'home') {
					// Since 2.8.0 the defaults are JimLunsford.com's three Start Here destinations.
					check(equal(own('proof-identity-destination-item').map(item => item.title), ['Why I Build This Way', 'Core Frameworks', 'About Jim Lunsford']) && own('proof-identity-latest-item').length === 3, `${label}: the three default Start Here destinations and three Latest Writing rows are single-destination rows`);
					check(equal(own('proof-identity-project-item').map(item => [item.title, item.links.map(([text, href]) => [text, href])]), projectCards.slice(0, 3)), `${label}: What I’m Building keeps every project link`);
				}
				if (name === 'the-work') {
					check(own('proof-start-card').length === 4 && own('proof-route-card').length >= 8 && own('proof-feed-item').length >= 4, `${label}: the four Start Here cards (since 2.7.0), Browse All Writing, problem routes and Recent Published Work are single-destination cards`);
					check(equal(own('proof-pillar-card').map(item => [item.title, item.links.map(([text]) => text)]), pillarLinks), `${label}: each pillar keeps its three links, in the link row`);
				}
				if (name === 'projects') {
					check(equal(own('proof-project-card').map(item => [item.title, item.links.map(([text, href]) => [text, href])]), projectCards), `${label}: project cards keep every link`);
					check(own('proof-feed-item').length > 0, `${label}: Project Notes are single-destination cards`);
				}
				if (name === 'category') check(equal(own('proof-feed-item').map(item => item.title), [1, 2, 3, 4, 5, 6].map(number => `Articles fixture ${number}`)), `${label}: the six Articles posts are single-destination cards`);
				if (Object.hasOwn(tagPosts, name)) check(equal(own('proof-feed-item').map(item => item.title), tagPosts[name]) && state.items.length === tagPosts[name].length, `${label}: the tag's published posts, newest first, are single-destination cards`);
				if (['not-found', 'search-empty'].includes(name)) check(equal(own('proof-route-card').map(item => item.title), recoveryRoutes), `${label}: six recovery routes are single-destination cards`);
				if (name === 'series') {
					check(equal(own('proof-series-previous').concat(own('proof-series-next'), own('proof-series-all')).map(item => [item.title, item.links[0][1]]), [
						['Recovery Standards fixture 3', site('/recovery-standards-fixture-3/')], ['Recovery Standards fixture 1', site('/recovery-standards-fixture-1/')], ['All Recovery Standards Posts (3)', site('/category/recovery-standards/')],
					]), `${label}: the series block shows the older post, the newer post and the archive with its count`);
					check(equal(own('proof-series-previous').concat(own('proof-series-next')).map(item => item.meta.map(([kind]) => kind)), [['label'], ['label']]), `${label}: Previous and Next carry their labels`);
				}

				// Hover anywhere on a single-destination item underlines its title;
				// keyboard focus shows a ring around the item and underlines the
				// title; a click away from the title follows the link. The first item
				// of each pattern on the page whose link stays on the disposable
				// site: the suite never follows a link off it (before 2.8.0 the
				// first default Start Here destination was an off-site Microblog
				// link).
				const seen = new Set();
				const indexes = [];
				const onSite = item => item.links.some(([, href, role]) => role === 'title' && new URL(href).origin === base.origin);
				state.items.forEach((item, index) => { if (item.kind.endsWith('destination') && !seen.has(item.own) && onSite(item)) { seen.add(item.own); indexes.push(index); } });
				check(destinations.every(item => seen.has(item.own)), `${label}: every single-destination pattern has an item that links within the site to check`);
				for (const index of indexes) {
					const item = page.locator('.proof-item').nth(index);
					const link = item.locator('.proof-item-title > a.proof-item-link');
					const own = state.items[index].own;
					await center(item);
					const area = await item.boundingBox();
					await page.mouse.move(area.x + area.width - 6, area.y + area.height - 6);
					const hover = await link.evaluate(element => [getComputedStyle(element).textDecorationLine, getComputedStyle(element).color, getComputedStyle(element.parentElement, '::after').color]);
					check(equal(hover, ['underline', 'rgb(23, 23, 23)', 'rgb(23, 23, 23)']), `${label}: hovering a ${own} away from its title underlines the title and darkens the arrow`);
					await page.mouse.move(0, 0);
					await link.focus();
					await page.keyboard.press('Shift+Tab');
					await page.keyboard.press('Tab');
					const focus = await link.evaluate(element => {
						const own = getComputedStyle(element), ring = getComputedStyle(element, '::after');
						return [element === document.activeElement, element.matches(':focus-visible'), own.outlineStyle, own.textDecorationLine, ring.outlineStyle, ring.outlineWidth, ring.outlineColor, ring.outlineOffset];
					});
					check(equal(focus, [true, true, 'none', 'underline', 'solid', '2px', 'rgb(13, 103, 198)', '6px']), `${label}: Tab focus on a ${own} rings the whole item in the link blue and underlines the title`);
					const capture = `${name}-${own}-${width}`;
					if (output && javaScriptEnabled && !sharedCaptures.has(capture) && ['proof-identity-latest-item', 'proof-feed-item', 'proof-route-card', 'proof-series-next'].includes(own)) {
						sharedCaptures.add(capture);
						// Centered, so the whole ring is in the viewport.
						await center(item);
						const ring = await item.boundingBox();
						const x = Math.max(0, ring.x - 16), y = Math.max(0, ring.y - 16);
						await page.screenshot({ path: path.join(output, `focus-${capture}.png`), clip: { x, y, width: Math.min(width - x, ring.width + 32), height: Math.min(900 - y, ring.height + 32) } });
					}
					await page.keyboard.press('Shift+Tab');
					const href = await link.getAttribute('href');
					await center(item);
					const target = await item.boundingBox();
					await Promise.all([page.waitForEvent('load'), page.mouse.click(target.x + 6, target.y + target.height - 6)]);
					check(page.url() === new URL(href, base).href, `${label}: a click on a ${own} away from its title opens ${new URL(href, base).pathname}${new URL(href, base).search}`);
					await go(route, status);
				}
				if (output && javaScriptEnabled) await page.screenshot({ path: path.join(output, `shared-${name}-${width}.png`), fullPage: true });
			}
			// The series block at the ends of the series: no Previous on the
			// oldest post, no Next on the newest.
			for (const [route, rows] of [
				['/recovery-standards-fixture-3/', [['proof-series-next', 'Recovery Standards fixture 2'], ['proof-series-all', 'All Recovery Standards Posts (3)']]],
				['/recovery-standards-fixture-1/', [['proof-series-previous', 'Recovery Standards fixture 2'], ['proof-series-all', 'All Recovery Standards Posts (3)']]],
				['/articles-fixture-1/', []],
			]) {
				await go(route, 200);
				const series = await page.evaluate(() => {
					const nav = document.querySelector('nav.proof-series-nav');
					const after = (first, second) => !!first && !!second && !!(first.compareDocumentPosition(second) & Node.DOCUMENT_POSITION_FOLLOWING);
					return nav && {
						name: nav.getAttribute('aria-label'),
						rows: [...nav.querySelectorAll('li')].map(row => [row.classList[0], row.querySelector('.proof-item-title').textContent.trim()]),
						placed: after(document.querySelector('.proof-entry-content'), nav) && after(nav, document.querySelector('.proof-about-writing')) && !document.querySelector('.proof-entry-content').contains(nav),
						overflow: document.documentElement.scrollWidth > innerWidth,
					};
				});
				const label = `${width} ${route}${mode}`;
				if (!rows.length) { check(series === null, `${label}: a post outside any series shows no series block`); continue; }
				check(series.name === 'Recovery Standards Series' && equal(series.rows, rows) && series.placed && !series.overflow, `${label}: ${rows[0][0] === 'proof-series-next' ? 'the oldest post has no Previous' : 'the newest post has no Next'}; the block sits between the post content and About This Writing`);
			}
			check(errors.length === 0, `${width} shared items${mode}: no browser JavaScript exceptions`);
			await context.close();
		}
	}

	// 2.4.0: Projects, the homepage, the résumé, a Build Notes archive and an
	// ordinary tag archive, at 1365 and 390 pixels, with and without
	// JavaScript. Each shows the status lines, Build Notes links and titles it
	// should; has no horizontal scroll; rings every link it reaches with Tab;
	// logs no console error; and requests nothing from any other host. A
	// screenshot records each page, and close-ups record card one and each new
	// or renamed link with its focus ring.
	const v240Pages = [['projects', '/projects/'], ['home', '/'], ['resume', '/resume/'], ['build-notes', '/tag/fixture-build-notes/'], ['ordinary-tag', '/tag/fixture-ordinary-tag/']];
	const cardStatuses = [['Fixture Web Application', 'v0.8.2 · November 2026'], ['Fixture Browser Game', null], ['Fixture Recovery Notes', null], ['Fixture WordPress Plugin', 'Plugin directory · 1.2.0']];
	const v240State = () => {
		const text = element => element ? element.textContent.replace(/\s+/g, ' ').trim() : null;
		const visible = element => element.getClientRects().length > 0 && getComputedStyle(element).visibility !== 'hidden';
		return {
			js: document.documentElement.classList.contains('js'),
			overflow: document.documentElement.scrollWidth > innerWidth || document.body.scrollWidth > innerWidth,
			heading: text(document.querySelector('main h1')),
			cards: [...document.querySelectorAll('.proof-project-card, .proof-identity-project-item')].map(card => {
				const title = card.querySelector('.proof-item-title'), status = card.querySelector('.proof-project-card-status');
				const style = status && getComputedStyle(status);
				return {
					title: text(title), status: text(status),
					// Right under the title: the next element, a plain paragraph with no link.
					placed: !status || (status.previousElementSibling === title && status.tagName === 'P' && !status.querySelector('a') && status.closest('h1, h2, h3, h4, a') === null),
					style: style && [style.fontSize, style.color, style.marginTop, style.marginBottom, style.fontWeight],
					links: [...card.querySelectorAll('.proof-project-card-links a')].map(link => [text(link), link.href, link.getAttribute('aria-label')]),
				};
			}),
			headerLinks: [...document.querySelectorAll('.proof-archive-layout > header a, .proof-resume-header .proof-resume-actions a')].map(link => [text(link), link.href]),
			posts: [...document.querySelectorAll('.proof-archive-layout .proof-feed-item .proof-item-title')].map(text),
			links: [...document.querySelectorAll('a[href]')].filter(visible).length,
			resume: document.querySelector('.proof-resume-page') && {
				header: [...document.querySelector('.proof-resume-header').children].map(element => element.classList[0]),
				last: text(document.querySelector('.proof-resume-page').lastElementChild.querySelector('h2')),
				removed: document.querySelectorAll('.proof-resume-availability, .proof-resume-closing, .proof-resume-page .proof-button').length,
			},
		};
	};
	// Where keyboard focus is after a Tab, with the ring it shows: the link's
	// own outline or, on a shared item's title link, the ring around the item.
	const tabStop = () => {
		const element = document.activeElement;
		if (!element || element === document.body || element === document.documentElement) return null;
		const seen = element.hasAttribute('data-proof-tab-stop');
		element.setAttribute('data-proof-tab-stop', '');
		const own = getComputedStyle(element), ring = getComputedStyle(element, '::after');
		return {
			seen, link: element.matches('a[href]'), name: (element.getAttribute('aria-label') || element.textContent).replace(/\s+/g, ' ').trim().slice(0, 80),
			focusVisible: element.matches(':focus-visible'),
			outline: [own.outlineStyle, parseFloat(own.outlineWidth), own.outlineColor],
			ring: element.classList.contains('proof-item-link') ? [ring.outlineStyle, parseFloat(ring.outlineWidth), ring.outlineColor] : null,
		};
	};
	const ringed = stop => stop.focusVisible && ((stop.outline[0] === 'solid' && stop.outline[1] >= 2) || (!!stop.ring && stop.ring[0] === 'solid' && stop.ring[1] >= 2));
	// Resolves once five reads of the scroll position, 50 milliseconds apart,
	// agree (or after three seconds). Tabbing through a page leaves smooth
	// scrolls running, and an instant scroll does not always end them. The
	// reads come from here: with JavaScript off, the page runs no timer or
	// animation-frame callbacks of its own.
	const still = async page => {
		const deadline = Date.now() + 3000;
		let last = null, same = 0;
		while (same < 4 && Date.now() < deadline) {
			const now = await page.evaluate(() => `${scrollX},${scrollY}`);
			same = now === last ? same + 1 : 0;
			last = now;
			await new Promise(resolve => setTimeout(resolve, 50));
		}
	};
	const v240Captures = [];
	for (const width of [1365, 390]) {
		for (const javaScriptEnabled of [true, false]) {
			const mode = javaScriptEnabled ? 'js' : 'nojs';
			const context = await browser.newContext({ viewport: { width, height: 900 }, javaScriptEnabled });
			const page = await context.newPage();
			const problems = [], hosts = new Set();
			page.on('pageerror', error => problems.push(`exception: ${error.message}`));
			page.on('console', message => { if (message.type() === 'error') problems.push(`console: ${message.text()}`); });
			page.on('request', request => { const url = new URL(request.url()); if (!['data:', 'blob:'].includes(url.protocol)) hosts.add(url.host); });
			for (const [name, route] of v240Pages) {
				const label = `${width} ${name} ${javaScriptEnabled ? 'with' : 'without'} JavaScript`;
				const response = await page.goto(site(route), { waitUntil: javaScriptEnabled ? 'networkidle' : 'load' });
				assert.equal(response.status(), 200, `${route} must return 200`);
				assert.equal(response.headers()['x-proof-disposable-test-site'], '1', 'Disposable fixture marker required.');
				await page.mouse.move(0, 0);
				const state = await page.evaluate(v240State);
				check(state.js === javaScriptEnabled && !state.overflow, `${label}: ${javaScriptEnabled ? 'runs' : 'does not run'} JavaScript; no horizontal scroll`);
				if (output) {
					const file = `v240-${name}-${width}-${mode}.png`;
					await page.screenshot({ path: path.join(output, file), fullPage: true });
					v240Captures.push(file);
				}
				if (name === 'projects' || name === 'home') {
					const shown = name === 'home' ? 3 : 4;
					check(equal(state.cards.map(card => [card.title, card.status]), cardStatuses.slice(0, shown)), `${label}: a status line on ${name === 'home' ? 'card one' : 'cards one and four'} only`);
					check(state.cards.every(card => card.placed && (!card.style || equal(card.style, ['13px', 'rgb(100, 100, 100)', '0px', '0px', '400']))), `${label}: each status line is a plain paragraph right under its title, 13px in the muted color`);
					check(equal(state.cards.map(card => card.links), projectCards.slice(0, shown).map(([title, links]) => links.map(([text, href]) => [text, href, `${text}: ${title}`]))), `${label}: Build Notes after Visit Site and Source on card one only, named for its project`);
					if (output) {
						const card = page.locator(name === 'home' ? '.proof-identity-project-item' : '.proof-project-card').first();
						await center(card);
						const file = `v240-${name}-card-${width}-${mode}.png`;
						await card.screenshot({ path: path.join(output, file) });
						v240Captures.push(file);
					}
				}
				if (name === 'resume') {
					check(equal(state.headerLinks, [['Contact', site('/contact-jim-lunsford/')], ['GitHub', 'https://github.com/jimlunsford'], ['Projects', site('/projects/')], ['Writing', site('/the-work/')]]), `${label}: the header links read Contact, GitHub, Projects and Writing, which leads to The Work`);
					// 2.9.2: no line between the summary and the links, and the
					// page ends after Education & Training.
					check(equal(state.resume.header, ['proof-page-title', 'proof-resume-headline', 'proof-resume-summary', 'proof-link-row']), `${label}: the header is the title, headline, summary and links, nothing else`);
					check(state.resume.last === 'Education & Training' && equal(state.resume.removed, 0), `${label}: Education & Training is the last section`);
					if (output) {
						const file = `v292-resume-end-${width}-${mode}.png`;
						await page.locator('.proof-resume-page > :last-child').screenshot({ path: path.join(output, file) });
						v240Captures.push(file);
					}
				}
				if (name === 'build-notes') {
					check(state.heading === 'Build Notes: Fixture Web Application' && equal(state.headerLinks, [['All Projects', site('/projects/')]]), `${label}: titled Build Notes: Fixture Web Application, with a link to Projects`);
					check(equal(state.posts, tagPosts['build-notes']), `${label}: the tag's three published posts, newest first`);
				}
				if (name === 'ordinary-tag') {
					check(state.heading === 'Fixture ordinary tag' && equal(state.headerLinks, []) && equal(state.posts, tagPosts['ordinary-tag']), `${label}: titled with the tag name, no Projects link, its two posts`);
				}
				// Tab from the top of the page through every link and back out.
				// The first Tab starts from a marker focused at the top of <body>,
				// as the other keyboard checks here start from a focused element.
				// With nothing focused, the browser picks where the first Tab
				// lands, from a starting point that earlier actions on the page,
				// such as a click, can move. Tab cannot reach the marker, and it
				// is removed afterwards.
				const started = await page.evaluate(() => {
					const marker = document.createElement('span');
					marker.tabIndex = -1;
					marker.style.position = 'absolute';
					marker.setAttribute('data-proof-tab-start', '');
					document.body.prepend(marker);
					marker.focus({ preventScroll: true });
					window.scrollTo({ top: 0, left: 0, behavior: 'instant' });
					return document.activeElement === marker && window.scrollY === 0;
				});
				const stops = [];
				for (let count = 0; count < 300; count++) {
					await page.keyboard.press('Tab');
					const stop = await page.evaluate(tabStop);
					if (!stop || stop.seen) break;
					stops.push(stop);
				}
				// The links Tab reached are the visible ones: name any it missed
				// or reached while hidden, so a failure says where it went wrong.
				const reach = await page.evaluate(() => {
					document.querySelector('[data-proof-tab-start]')?.remove();
					const name = element => (element.getAttribute('aria-label') || element.textContent).replace(/\s+/g, ' ').trim().slice(0, 80);
					const visible = element => element.getClientRects().length > 0 && getComputedStyle(element).visibility !== 'hidden';
					const all = [...document.querySelectorAll('a[href]')];
					return {
						missed: all.filter(link => visible(link) && !link.hasAttribute('data-proof-tab-stop')).map(name),
						hidden: all.filter(link => !visible(link) && link.hasAttribute('data-proof-tab-stop')).map(name),
					};
				});
				const links = stops.filter(stop => stop.link);
				const unringed = links.filter(stop => !ringed(stop));
				const gaps = [
					!started && 'could not start from the top of the page',
					reach.missed.length && `not reached: ${reach.missed.join(', ')}`,
					reach.hidden.length && `reached while hidden: ${reach.hidden.join(', ')}`,
					unringed.length && `no ring: ${unringed.map(stop => stop.name).join(', ')}`,
				].filter(Boolean);
				check(links.length === state.links && gaps.length === 0, `${label}: Tab reaches all ${state.links} visible links and a focus ring outlines each${links.length !== state.links || gaps.length ? ` (reached ${links.length}, from ${stops[0]?.name ?? 'nothing'} to ${stops.at(-1)?.name ?? 'nothing'}; ${gaps.join('; ') || 'no other gaps'})` : ''}`);
				// Close-ups of the new and renamed links, focused from the keyboard.
				const targets = {
					projects: ['.proof-project-cards', 'Build Notes: Fixture Web Application'], home: ['.proof-identity-build-write', 'Build Notes: Fixture Web Application'],
					resume: ['.proof-resume-header', 'Writing'], 'build-notes': ['.proof-archive-layout > header', 'All Projects'],
				};
				if (targets[name]) {
					const link = page.locator(targets[name][0]).getByRole('link', { name: targets[name][1], exact: true });
					await link.focus();
					await page.keyboard.press('Shift+Tab');
					await page.keyboard.press('Tab');
					const focus = await link.evaluate(element => [element === document.activeElement, element.matches(':focus-visible'), getComputedStyle(element).outlineStyle, getComputedStyle(element).outlineWidth, getComputedStyle(element).outlineColor, getComputedStyle(element).outlineOffset]);
					check(equal(focus, [true, true, 'solid', '2px', 'rgb(13, 103, 198)', '3px']), `${label}: ${targets[name][1]} shows the link-blue focus ring when reached with Tab`);
					if (output) {
						// The link's whole row, so the ring shows beside the links around it.
						// The scrolls the Tab traversal and focus changes started finish
						// first, so the row holds still between measuring and capturing.
						await still(page);
						await center(link);
						await still(page);
						const area = await link.locator('xpath=..').boundingBox();
						const x = Math.max(0, area.x - 16), y = Math.max(0, area.y - 16);
						const file = `v240-focus-${name}-${width}-${mode}.png`;
						await page.screenshot({ path: path.join(output, file), clip: { x, y, width: Math.min(width - x, area.width + 32), height: Math.min(900 - y, area.height + 32) } });
						v240Captures.push(file);
					}
				}
			}
			check(problems.length === 0, `${width} 2.4.0 pages ${javaScriptEnabled ? 'with' : 'without'} JavaScript: no console errors or exceptions${problems.length ? ` (${problems.join(' | ')})` : ''}`);
			check(equal([...hosts], [base.host]), `${width} 2.4.0 pages ${javaScriptEnabled ? 'with' : 'without'} JavaScript: every request stays on the disposable site (${[...hosts].join(', ')})`);
			await context.close();
		}
	}
	results.v240Screenshots = v240Captures;

	// 2.5.0: the fifth card and Position. The proof_fixture_fifth_first cookie
	// fills in the fifth card and gives it position 1, so it leads the Projects
	// page and What I'm Building, which then shows it and the first two of the
	// other cards. Without the cookie, both pages show the four cards above in
	// card order and nothing of the fifth slot. At 1365 and 390 pixels, with and
	// without JavaScript, each state shows its cards in order with their status
	// lines and links; keeps the Projects grid and the homepage's two columns in
	// place; has no horizontal scroll; moves Tab through the card links in the
	// order shown, each ringed; logs no console error; and requests nothing from
	// any other host. The fifth card's notes tag archive is titled for it only
	// while the card uses the tag. A screenshot records every page in both
	// states, and close-ups record the first card and its focused Build Notes
	// link with the cookie.
	const fifthCard = ['Fixture Fifth Project', [['Visit Site', 'https://fifth.example/'], ['Source', 'https://github.com/proof-fixture/fifth-project'], ['Build Notes', site('/tag/fixture-fifth-notes/')]]];
	const v250States = [
		['defaults', [], projectCards, cardStatuses],
		['fifth-first', ['proof_fixture_fifth_first'], [fifthCard, ...projectCards], [['Fixture Fifth Project', 'v0.1.0 · December 2026'], ...cardStatuses]],
	];
	// Where each card sits: in the Projects grid, two columns above 920 pixels
	// and one below; in What I'm Building, one list.
	const cardBoxes = () => {
		const box = element => element.getBoundingClientRect().toJSON();
		const list = document.querySelector('.proof-project-grid, .proof-identity-project-list');
		return { list: box(list), cards: [...list.children].map(box) };
	};
	const v250Captures = [];
	for (const [stateName, cookies, cards, statuses] of v250States) {
		const fifth = cookies.length > 0;
		for (const width of [1365, 390]) {
			for (const javaScriptEnabled of [true, false]) {
				const mode = javaScriptEnabled ? 'js' : 'nojs';
				const context = await browser.newContext({ viewport: { width, height: 900 }, javaScriptEnabled });
				await context.addCookies(cookies.map(name => ({ name, value: '1', url: base.href })));
				const page = await context.newPage();
				const problems = [], hosts = new Set();
				page.on('pageerror', error => problems.push(`exception: ${error.message}`));
				page.on('console', message => { if (message.type() === 'error') problems.push(`console: ${message.text()}`); });
				page.on('request', request => { const url = new URL(request.url()); if (!['data:', 'blob:'].includes(url.protocol)) hosts.add(url.host); });
				for (const [name, route] of [['projects', '/projects/'], ['home', '/'], ['fifth-notes', '/tag/fixture-fifth-notes/']]) {
					const label = `${width} ${stateName} ${name} ${javaScriptEnabled ? 'with' : 'without'} JavaScript`;
					const response = await page.goto(site(route), { waitUntil: javaScriptEnabled ? 'networkidle' : 'load' });
					assert.equal(response.status(), 200, `${route} must return 200`);
					assert.equal(response.headers()['x-proof-disposable-test-site'], '1', 'Disposable fixture marker required.');
					await page.mouse.move(0, 0);
					const state = await page.evaluate(v240State);
					check(state.js === javaScriptEnabled && !state.overflow, `${label}: ${javaScriptEnabled ? 'runs' : 'does not run'} JavaScript; no horizontal scroll`);
					if (output) {
						const file = `v250-${stateName}-${name}-${width}-${mode}.png`;
						await page.screenshot({ path: path.join(output, file), fullPage: true });
						v250Captures.push(file);
					}
					if (name === 'fifth-notes') {
						check(fifth
							? state.heading === 'Build Notes: Fixture Fifth Project' && equal(state.headerLinks, [['All Projects', site('/projects/')]])
							: state.heading === 'Fixture fifth notes' && equal(state.headerLinks, []),
						`${label}: ${fifth ? 'titled Build Notes: Fixture Fifth Project, with a link to Projects' : 'no card uses the tag, so it is an ordinary tag archive with no Projects link'}`);
						check(equal(state.posts, ['Project fixture 3', 'Project fixture 6']), `${label}: the tag's two published posts, newest first`);
						continue;
					}
					const shown = name === 'home' ? 3 : cards.length;
					check(equal(state.cards.map(card => [card.title, card.status]), statuses.slice(0, shown)), `${label}: ${statuses.slice(0, shown).map(([title]) => title).join(', ')}, in that order, with their status lines`);
					check(state.cards.every(card => card.placed && (!card.style || equal(card.style, ['13px', 'rgb(100, 100, 100)', '0px', '0px', '400']))), `${label}: each status line is a plain paragraph right under its title, 13px in the muted color`);
					check(equal(state.cards.map(card => card.links), cards.slice(0, shown).map(([title, links]) => links.map(([text, href]) => [text, href, `${text}: ${title}`]))), `${label}: each card's links, named for its project${fifth ? '; the fifth card has Visit Site, Source and Build Notes' : ''}`);
					const boxes = await page.evaluate(cardBoxes);
					const columns = name === 'projects' && width > 920 ? 2 : 1;
					const inPlace = boxes.cards.length === shown && boxes.cards.every((card, index) => {
						const row = Math.floor(index / columns), first = boxes.cards[row * columns];
						return Math.abs(card.top - first.top) < 0.5
							&& (index % columns === 0 ? Math.abs(card.left - boxes.list.left) < 0.5 : card.left >= boxes.cards[index - 1].right)
							&& card.right <= boxes.list.right + 0.5
							&& (row === 0 || card.top >= boxes.cards[index - columns].bottom - 0.5)
							&& (columns === 2 || Math.abs(card.width - boxes.list.width) < 0.5);
					});
					check(inPlace, `${label}: ${columns === 2 ? 'two cards to a row, left to right, then down' : 'one card to a row, at full width'}`);
					if (name === 'home') {
						const home = await homeState(page);
						const [building, writing] = home.columns;
						check(home.columns.length === 2 && building.heading === 'What I’m Building' && writing.heading === 'Latest Writing' && home.columns.every(column => column.contained)
							&& (width > 880
								? Math.abs(building.top - writing.top) < 0.5 && writing.left >= building.right && Math.abs(building.width - writing.width) < 0.5
								: writing.top >= building.bottom - 0.5 && [building, writing].every(column => Math.abs(column.width - home.section.width) < 0.5)),
						`${label}: What I’m Building ${width > 880 ? 'beside' : 'above'} Latest Writing, in ${width > 880 ? 'two equal columns' : 'one column'}`);
						check(equal(home.sections.slice(0, 3), ['hero', 'build-write', 'start-here']) && equal(home.posts, newestPosts) && equal(home.more, [['All Projects', site('/projects/')], ['All Writing', site('/the-work/')]]), `${label}: Build / Write follows the hero, with the three newest posts and its All Projects and All Writing links`);
					}
					// Tab from just before the cards: it reaches their links in the
					// order the cards are shown, and rings each one.
					const started = await page.evaluate(() => {
						const marker = document.createElement('span');
						marker.tabIndex = -1;
						marker.setAttribute('data-proof-tab-start', '');
						const list = document.querySelector('.proof-project-grid, .proof-identity-project-list');
						list.parentElement.insertBefore(marker, list);
						marker.focus({ preventScroll: true });
						return document.activeElement === marker;
					});
					const expected = cards.flatMap(([title, links]) => links.map(([text]) => `${text}: ${title}`)).slice(0, 4);
					const stops = [];
					for (const _ of expected) {
						await page.keyboard.press('Tab');
						stops.push(await page.evaluate(tabStop));
					}
					await page.evaluate(() => document.querySelector('[data-proof-tab-start]')?.remove());
					check(started && equal(stops.map(stop => stop?.name), expected) && stops.every(stop => stop.link && ringed(stop)), `${label}: Tab reaches ${expected.join(', ')}, in that order, each with a focus ring${started && equal(stops.map(stop => stop?.name), expected) ? '' : ` (reached ${stops.map(stop => stop?.name).join(', ')})`}`);
					if (fifth) {
						const link = page.locator(name === 'home' ? '.proof-identity-build-write' : '.proof-project-cards').getByRole('link', { name: 'Build Notes: Fixture Fifth Project', exact: true });
						await link.focus();
						await page.keyboard.press('Shift+Tab');
						await page.keyboard.press('Tab');
						const focus = await link.evaluate(element => [element === document.activeElement, element.matches(':focus-visible'), getComputedStyle(element).outlineStyle, getComputedStyle(element).outlineWidth, getComputedStyle(element).outlineColor, getComputedStyle(element).outlineOffset]);
						check(equal(focus, [true, true, 'solid', '2px', 'rgb(13, 103, 198)', '3px']), `${label}: Build Notes: Fixture Fifth Project shows the link-blue focus ring when reached with Tab`);
						if (output) {
							await still(page);
							const card = page.locator(name === 'home' ? '.proof-identity-project-item' : '.proof-project-card').first();
							await center(card);
							await still(page);
							const file = `v250-${name}-card-${width}-${mode}.png`;
							await card.screenshot({ path: path.join(output, file) });
							v250Captures.push(file);
						}
					}
				}
				check(problems.length === 0, `${width} 2.5.0 ${stateName} pages ${javaScriptEnabled ? 'with' : 'without'} JavaScript: no console errors or exceptions${problems.length ? ` (${problems.join(' | ')})` : ''}`);
				check(equal([...hosts], [base.host]), `${width} 2.5.0 ${stateName} pages ${javaScriptEnabled ? 'with' : 'without'} JavaScript: every request stays on the disposable site (${[...hosts].join(', ')})`);
				await context.close();
			}
		}
	}
	results.v250Screenshots = v250Captures;

	// 2.5.1: no archive has a kicker. archive.php's header (tags, Build Notes,
	// dates, authors) starts with its title, as a category archive's does, so
	// at 1365 and 390 pixels, with and without JavaScript, a tag archive's title
	// must sit exactly where a category archive's sits, in the same type. Once
	// at each width the kicker 2.5.0 printed is put back in front of the title,
	// in the page's own DOM, to measure how far it pushed the title down:
	// theme.css is unchanged in 2.5.1, so that is 2.5.0's layout. The live
	// checks the deploy makes on JimLunsford.com are made here first: a Build
	// Notes archive with no "Archive" in its header, titled "Build Notes: ..."
	// with an All Projects link; Visit Site and Build Notes on Projects; All
	// Projects and Latest Writing on the homepage; All Discipline Dispatch Posts
	// in a Discipline Dispatch post's series links; Start Here and Recent Posts
	// on the Discipline Dispatch archive. Viewport screenshots, with
	// JavaScript, record the two tag archives' headers and a category
	// archive's.
	const archiveHeaderState = () => {
		const text = element => element ? element.textContent.replace(/\s+/g, ' ').trim() : null;
		const header = document.querySelector('.proof-archive-layout > header');
		const title = header.querySelector('h1.proof-page-title');
		const next = header.nextElementSibling;
		const box = element => element.getBoundingClientRect();
		const type = getComputedStyle(title), own = getComputedStyle(header);
		const row = header.querySelector('.proof-link-row');
		return {
			js: document.documentElement.classList.contains('js'),
			classes: header.className,
			first: header.firstElementChild === title,
			kickers: document.querySelectorAll('.proof-archive-layout > header .proof-kicker').length,
			text: text(header),
			title: text(title),
			links: row ? [...row.querySelectorAll('a')].map(text) : [],
			headings: [...document.querySelectorAll('.proof-archive-layout h2')].map(text),
			headerTop: box(header).top + scrollY,
			titleTop: box(title).top + scrollY,
			titleLeft: box(title).left,
			titleHeight: box(title).height,
			type: [type.fontSize, type.lineHeight, type.fontWeight, type.letterSpacing, type.marginTop, type.marginBottom, type.color],
			header: [own.paddingTop, own.borderTopWidth, own.borderTopStyle, own.marginTop],
			below: next ? box(next).top - box(header).bottom : null,
			overflow: document.documentElement.scrollWidth > innerWidth || document.body.scrollWidth > innerWidth,
		};
	};
	// How far the title drops with 2.5.0's kicker back in front of it.
	const kickerDrop = () => {
		const header = document.querySelector('.proof-archive-layout > header');
		const title = header.querySelector('h1.proof-page-title');
		const before = title.getBoundingClientRect().top;
		const kicker = document.createElement('p');
		kicker.className = 'proof-kicker';
		kicker.textContent = 'Archive';
		header.insertBefore(kicker, title);
		const drop = title.getBoundingClientRect().top - before;
		kicker.remove();
		return drop;
	};
	const v251Archives = [['build-notes', '/tag/fixture-build-notes/'], ['ordinary-tag', '/tag/fixture-ordinary-tag/'], ['category', '/category/discipline-dispatch/'], ['articles', '/category/articles/']];
	const v251Captures = [];
	results.v251Headers = {};
	for (const width of [1365, 390]) {
		for (const javaScriptEnabled of [true, false]) {
			const mode = javaScriptEnabled ? 'js' : 'nojs';
			const context = await browser.newContext({ viewport: { width, height: 900 }, javaScriptEnabled });
			const page = await context.newPage();
			const problems = [], hosts = new Set();
			page.on('pageerror', error => problems.push(`exception: ${error.message}`));
			page.on('console', message => { if (message.type() === 'error') problems.push(`console: ${message.text()}`); });
			page.on('request', request => { const url = new URL(request.url()); if (!['data:', 'blob:'].includes(url.protocol)) hosts.add(url.host); });
			const load = async route => {
				const response = await page.goto(site(route), { waitUntil: javaScriptEnabled ? 'networkidle' : 'load' });
				assert.equal(response.status(), 200, `${route} must return 200`);
				assert.equal(response.headers()['x-proof-disposable-test-site'], '1', 'Disposable fixture marker required.');
			};
			const headers = {};
			for (const [name, route] of v251Archives) {
				await load(route);
				headers[name] = await page.evaluate(archiveHeaderState);
				if (javaScriptEnabled && ['build-notes', 'ordinary-tag'].includes(name)) headers[name].kickerDrop = await page.evaluate(kickerDrop);
				if (output && javaScriptEnabled && name !== 'articles') {
					const file = `v251-${name}-${width}.png`;
					await page.screenshot({ path: path.join(output, file) });
					v251Captures.push(file);
				}
			}
			const label = `${width} ${javaScriptEnabled ? 'with' : 'without'} JavaScript`;
			results.v251Headers[`${width}-${mode}`] = headers;
			for (const [name, state] of Object.entries(headers)) {
				const tag = ['build-notes', 'ordinary-tag'].includes(name);
				check(state.js === javaScriptEnabled && !state.overflow, `${label}, ${name}: ${javaScriptEnabled ? 'runs' : 'does not run'} JavaScript; no horizontal scroll`);
				check(state.first && state.kickers === 0 && state.classes === (tag ? 'proof-section-heading proof-block' : 'proof-archive-header proof-block'), `${label}, ${name}: no kicker; the header starts with the title and keeps its classes`);
				if (!tag) continue;
				check(!/\bArchive\b/.test(state.text), `${label}, ${name}: no "Archive" in the header`);
				for (const other of ['category', 'articles']) {
					const category = headers[other];
					check(Math.abs(state.headerTop - category.headerTop) < 0.5 && Math.abs((state.titleTop - state.headerTop) - (category.titleTop - category.headerTop)) < 0.5 && Math.abs(state.titleLeft - category.titleLeft) < 0.5,
						`${label}, ${name}: the title sits where the ${other} archive's sits, ${(state.titleTop - state.headerTop).toFixed(2)} pixels below the header's top, at ${state.titleTop.toFixed(2)}`);
					check(equal(state.type, category.type) && equal(state.header, category.header), `${label}, ${name}: the same title type and header padding as the ${other} archive`);
				}
				if (javaScriptEnabled) check(state.kickerDrop > 20, `${label}, ${name}: with 2.5.0's kicker back in place the title drops ${state.kickerDrop.toFixed(2)} pixels`);
			}
			check(headers['build-notes'].title === 'Build Notes: Fixture Web Application' && equal(headers['build-notes'].links, ['All Projects']), `${label}: the Build Notes archive is titled Build Notes: Fixture Web Application, with All Projects`);
			check(headers['build-notes'].headings.includes('Archived Posts') && headers['ordinary-tag'].headings.includes('Archived Posts'), `${label}: both tag archives keep their screen-reader heading, Archived Posts`);
			check(headers['ordinary-tag'].title === 'Fixture ordinary tag' && equal(headers['ordinary-tag'].links, []), `${label}: an ordinary tag archive is titled with its tag, with no Projects link`);
			check(headers.category.title === 'Discipline Dispatch' && headers.category.links[0] === 'Start Here' && headers.category.headings.includes('Recent Posts'), `${label}: the Discipline Dispatch archive shows Start Here and Recent Posts`);
			// The rest of the deploy's live checks.
			await load('/projects/');
			const cardLinks = await page.evaluate(() => [...document.querySelectorAll('.proof-project-card-links a')].map(link => link.textContent.trim()));
			check(cardLinks.includes('Visit Site') && cardLinks.includes('Build Notes') && !cardLinks.some(text => ['Visit site', 'Build notes'].includes(text)), `${label}: Projects card links read Visit Site and Build Notes`);
			await load('/');
			const home = await page.evaluate(() => ({ links: [...document.querySelectorAll('a')].map(link => link.textContent.trim()), headings: [...document.querySelectorAll('h2')].map(heading => heading.textContent.trim()) }));
			check(home.links.includes('All Projects') && home.headings.includes('Latest Writing') && !home.links.includes('All projects'), `${label}: the homepage shows All Projects and Latest Writing`);
			await load('/discipline-dispatch-fixture-2/');
			const series = await page.evaluate(() => {
				const nav = document.querySelector('.proof-series-nav');
				return nav && [nav.getAttribute('aria-label'), [...nav.querySelectorAll('.proof-series-all a')].map(link => link.textContent.trim())];
			});
			check(equal(series, ['Discipline Dispatch Series', ['All Discipline Dispatch Posts (3)']]), `${label}: a Discipline Dispatch post's series links read All Discipline Dispatch Posts (3)`);
			check(problems.length === 0, `${label}: no console errors or exceptions${problems.length ? `: ${problems.join('; ')}` : ''}`);
			check(equal([...hosts], [base.host]), `${label}: every request goes to the disposable site`);
			await context.close();
		}
	}
	results.v251Screenshots = v251Captures;
	// The measurements, for the release record: where each archive's title
	// sits, how far 2.5.0's kicker pushed it down, and the space between the
	// header and what follows it.
	for (const [key, headers] of Object.entries(results.v251Headers)) {
		const px = value => typeof value === 'number' ? `${value.toFixed(2)}px` : 'none';
		console.log(`2.5.1 ARCHIVE HEADERS, ${key}: ${Object.entries(headers).map(([name, state]) => `${name} title at ${px(state.titleTop)}, ${px(state.titleTop - state.headerTop)} below the header's top${state.kickerDrop === undefined ? '' : `, ${px(state.kickerDrop)} lower with 2.5.0's kicker`}, ${px(state.below)} to the next block`).join('; ')}.`);
	}

	// 2.5.2: a tag archive's cards carry no category label, as a category
	// archive's never have; a date archive's, whose posts mix categories, still
	// do. At 1365 and 390 pixels, with and without JavaScript, no card on the
	// Build Notes archive (three Projects posts) or the ordinary tag archive (an
	// Articles post and a Notes post) may show a label, and each card must be
	// laid out as a category archive's card is: the title first, the same
	// space above it, the same gaps to the meta and the excerpt, the same type
	// and padding, the same width, and the same grid. The year of the newest
	// post's archive, which holds a Projects post and a Law Enforcement post,
	// must label every card. With JavaScript the runner also puts 2.5.1's label
	// back in front of a Build Notes card's title, in the page, and measures
	// how far the title drops. Screenshots of each archive's cards are saved
	// with JavaScript.
	const feedCardState = () => {
		const box = element => element.getBoundingClientRect();
		const cards = [...document.querySelectorAll('.proof-post-feed > .proof-feed-item')];
		const feeds = [...document.querySelectorAll('.proof-post-feed')];
		return {
			js: document.documentElement.classList.contains('js'),
			overflow: document.documentElement.scrollWidth > innerWidth || document.body.scrollWidth > innerWidth,
			labels: [...document.querySelectorAll('.proof-feed-item .proof-item-label')].map(label => label.textContent.trim()),
			shownLabels: [...document.querySelectorAll('.proof-feed-item .proof-item-label')].filter(label => box(label).height > 0).length,
			grids: feeds.map(feed => { const css = getComputedStyle(feed); return [css.gridTemplateColumns.split(' ').length, css.rowGap, css.columnGap]; }),
			cards: cards.map(card => {
				const title = card.querySelector('.proof-item-title'), meta = card.querySelector('.proof-item-meta'), excerpt = card.querySelector('.proof-item-description');
				const css = getComputedStyle(card), type = getComputedStyle(title);
				return {
					children: [...card.children].map(child => child.className),
					firstIsTitle: card.firstElementChild === title,
					label: card.querySelector('.proof-item-label')?.textContent.trim() ?? null,
					padding: [css.paddingTop, css.paddingBottom, css.borderTopWidth, css.borderTopStyle, css.rowGap],
					type: [type.fontSize, type.lineHeight, type.fontWeight, type.letterSpacing, type.marginTop, type.marginBottom],
					titleOffset: box(title).top - box(card).top,
					metaGap: box(meta).top - box(title).bottom,
					excerptGap: excerpt ? box(excerpt).top - box(meta).bottom : null,
					width: box(card).width,
					left: box(card).left - box(card.parentElement).left,
				};
			}),
		};
	};
	// How far a Build Notes card's title drops with 2.5.1's label back in front of it.
	const labelDrop = () => {
		const card = document.querySelector('.proof-post-feed > .proof-feed-item');
		const title = card.querySelector('.proof-item-title');
		const before = title.getBoundingClientRect().top - card.getBoundingClientRect().top;
		const label = document.createElement('p');
		label.className = 'proof-kicker proof-kicker-linked proof-item-label';
		label.textContent = 'Projects';
		card.insertBefore(label, title);
		const drop = title.getBoundingClientRect().top - card.getBoundingClientRect().top - before;
		label.remove();
		return drop;
	};
	const close = (a, b) => typeof a === 'number' && typeof b === 'number' && Math.abs(a - b) < 0.5;
	const fixed = value => typeof value === 'number' ? value.toFixed(2) : 'none';
	const v252Captures = [];
	results.v252Cards = {};
	for (const width of [1365, 390]) {
		for (const javaScriptEnabled of [true, false]) {
			const mode = javaScriptEnabled ? 'js' : 'nojs';
			const label = `${width} ${javaScriptEnabled ? 'with' : 'without'} JavaScript`;
			const context = await browser.newContext({ viewport: { width, height: 900 }, javaScriptEnabled });
			const page = await context.newPage();
			const problems = [], hosts = new Set();
			page.on('pageerror', error => problems.push(`exception: ${error.message}`));
			page.on('console', message => { if (message.type() === 'error') problems.push(`console: ${message.text()}`); });
			page.on('request', request => { const url = new URL(request.url()); if (!['data:', 'blob:'].includes(url.protocol)) hosts.add(url.host); });
			const load = async route => {
				const response = await page.goto(site(route), { waitUntil: javaScriptEnabled ? 'networkidle' : 'load' });
				assert.equal(response.status(), 200, `${route} must return 200`);
				assert.equal(response.headers()['x-proof-disposable-test-site'], '1', 'Disposable fixture marker required.');
			};
			// The newest post, Why I Loved the Work, gives the year archive to load.
			await load('/category/law-enforcement-corrections/');
			const year = (await page.locator('.proof-feed-item .proof-item-meta span').first().textContent()).trim().slice(-4);
			check(/^\d{4}$/.test(year), `${label}: the newest post's year, ${year}, read from its card`);
			const archives = [['build-notes', '/tag/fixture-build-notes/'], ['ordinary-tag', '/tag/fixture-ordinary-tag/'], ['category', '/category/discipline-dispatch/'], ['articles', '/category/articles/'], ['date', `/${year}/`]];
			const states = {};
			for (const [name, route] of archives) {
				await load(route);
				states[name] = await page.evaluate(feedCardState);
				if (javaScriptEnabled && name === 'build-notes') states[name].labelDrop = await page.evaluate(labelDrop);
				if (output && javaScriptEnabled && name !== 'articles') {
					const file = `v252-${name}-${width}.png`;
					await page.locator('.proof-post-feed').last().screenshot({ path: path.join(output, file) });
					v252Captures.push(file);
				}
			}
			results.v252Cards[`${width}-${mode}`] = states;
			const reference = states.category.cards[0];
			// A card's place in the grid: the first column, or the second, one card and the column gap over.
			const columns = width === 1365 ? 2 : 1;
			const columnLeft = index => index % columns === 0 ? 0 : reference.width + parseFloat(states.category.grids[0][2]);
			for (const [name, state] of Object.entries(states)) {
				check(state.js === javaScriptEnabled && !state.overflow && state.cards.length > 0, `${label}, ${name}: ${state.cards.length} cards; ${javaScriptEnabled ? 'runs' : 'does not run'} JavaScript; no horizontal scroll`);
				check(state.grids.every(grid => equal(grid, states.category.grids[0])) && state.grids[0][0] === (width === 1365 ? 2 : 1), `${label}, ${name}: the category archive's card grid, ${state.grids[0][0]} column${state.grids[0][0] === 1 ? '' : 's'}`);
			}
			for (const name of ['build-notes', 'ordinary-tag']) {
				const state = states[name];
				check(state.labels.length === 0 && state.shownLabels === 0 && state.cards.every(card => card.label === null), `${label}, ${name}: no card shows a category label`);
				check(state.cards.length === (name === 'build-notes' ? 3 : 2), `${label}, ${name}: all ${state.cards.length} of its posts`);
				for (const [index, card] of state.cards.entries()) {
					check(card.firstIsTitle && equal(card.children, reference.children), `${label}, ${name} card ${index + 1}: the title comes first, then the meta and the excerpt, as on the category archive`);
					check(equal(card.padding, reference.padding) && equal(card.type, reference.type), `${label}, ${name} card ${index + 1}: the category archive card's padding, gap and title type`);
					check(close(card.titleOffset, reference.titleOffset) && close(card.metaGap, reference.metaGap) && close(card.excerptGap, reference.excerptGap),
						`${label}, ${name} card ${index + 1}: the title ${fixed(card.titleOffset)} pixels below the card's top, then ${fixed(card.metaGap)} to the meta and ${fixed(card.excerptGap)} to the excerpt, as on the category archive`);
					check(close(card.width, reference.width) && close(card.left, columnLeft(index)), `${label}, ${name} card ${index + 1}: ${fixed(card.width)} pixels wide in column ${index % columns + 1}, as a category archive's card`);
				}
			}
			for (const other of ['category', 'articles']) {
				check(states[other].labels.length === 0 && states[other].cards.every(card => card.firstIsTitle && close(card.titleOffset, reference.titleOffset)), `${label}, ${other}: the category archive's cards have no label and start with the title, as before`);
			}
			const date = states.date;
			check(date.labels.length === date.cards.length && date.shownLabels === date.cards.length && new Set(date.labels).size > 1 && date.labels.includes('Projects'), `${label}, the ${year} archive: every card shows its category label (${[...new Set(date.labels)].join(', ')})`);
			check(date.cards.every(card => !card.firstIsTitle && card.titleOffset > reference.titleOffset + 10), `${label}, the ${year} archive: each label sits above its card's title`);
			if (javaScriptEnabled) check(states['build-notes'].labelDrop > 10 && close(states['build-notes'].labelDrop, date.cards[0].titleOffset - reference.titleOffset), `${label}: with 2.5.1's label back in place a Build Notes card's title drops ${fixed(states['build-notes'].labelDrop)} pixels, as far as a date archive card's title sits below its label`);
			check(problems.length === 0, `${label}: no console errors or exceptions${problems.length ? `: ${problems.join('; ')}` : ''}`);
			check(equal([...hosts], [base.host]), `${label}: every request goes to the disposable site`);
			await context.close();
		}
	}
	results.v252Screenshots = v252Captures;
	// The measurements, for the release record.
	for (const [key, states] of Object.entries(results.v252Cards)) {
		const px = value => typeof value === 'number' ? `${value.toFixed(2)}px` : 'none';
		console.log(`2.5.2 ARCHIVE CARDS, ${key}: ${Object.entries(states).map(([name, state]) => `${name} ${state.cards.length} cards, ${state.labels.length} labels, first title ${px(state.cards[0].titleOffset)} below the card's top, ${px(state.cards[0].metaGap)} to the meta, ${px(state.cards[0].excerptGap)} to the excerpt, ${px(state.cards[0].width)} wide${state.labelDrop === undefined ? '' : `, ${px(state.labelDrop)} lower with 2.5.1's label`}`).join('; ')}.`);
	}

	// 2.6.0: Follow's YouTube link, the hero's new copy and the résumé's
	// Selected Work. At 1365 and 390 pixels, with and without JavaScript, the
	// homepage's Follow list shows Microblog, X, GitHub, LinkedIn and YouTube,
	// the YouTube link right after LinkedIn's, styled and sized as LinkedIn's
	// and inside the list, and the hero shows its copy inside the hero, with no
	// horizontal scroll. Since 2.7.0 that copy is one paragraph, the short bio,
	// with no identity line. The résumé lists Free
	// Country, Bonumark Stream, Legend of the Green Dragon: Resurrection, Only
	// Empowerment and Proof, Free Country's entry styled and laid out as
	// Bonumark Stream's. With JavaScript, screenshots of the Follow list and
	// of Free Country's entry are saved.
	const identityCopy = [undefined, 'I build and maintain web applications, browser games, and publishing software, using AI workflows I built for coding and publishing. I write about AI and technology, and I\'ve published books on discipline and recovery. I build on my own time because I love the work. If something I\'ve built or written helps you, it did its job.'];
	const v260Home = () => {
		const box = element => element.getBoundingClientRect().toJSON();
		const properties = ['display', 'min-height', 'padding-top', 'padding-right', 'padding-bottom', 'padding-left', 'border-top', 'border-right', 'border-bottom', 'border-left', 'color', 'background-color', 'font-family', 'font-size', 'font-weight', 'line-height', 'text-decoration-line'];
		const list = document.querySelector('.proof-identity-social-list');
		const hero = document.querySelector('.proof-identity-card');
		return {
			js: document.documentElement.classList.contains('js'),
			overflow: document.documentElement.scrollWidth > innerWidth || document.body.scrollWidth > innerWidth,
			list: box(list),
			links: [...list.querySelectorAll('.proof-identity-social-item > .proof-identity-social-link')].map(link => {
				const css = getComputedStyle(link);
				return { text: link.textContent.trim(), href: link.href, style: properties.map(name => css.getPropertyValue(name)), box: box(link) };
			}),
			hero: box(hero),
			copy: ['.proof-identity-line', '.proof-identity-bio'].map(selector => hero.querySelector(selector)).map(element => element && { text: element.textContent.trim(), box: box(element) }),
		};
	};
	const v260Resume = () => {
		const box = element => element.getBoundingClientRect();
		const text = element => element?.textContent.trim();
		// The entry is a grid whose rows are as tall as its text, so its computed
		// grid-template-rows is a length in pixels that differs with the
		// description's length, as its height does.
		const sizes = ['width', 'height', 'inline-size', 'block-size', 'transform-origin', 'perspective-origin', 'grid-template-rows'];
		const items = [...document.querySelectorAll('.proof-resume-work-list > .proof-resume-work-item')];
		const parts = item => [item, item.querySelector('.proof-resume-label'), item.querySelector('.proof-resume-work-copy'), item.querySelector('h3'), item.querySelector('.proof-resume-work-copy > p:not(.proof-resume-inline-links)'), item.querySelector('.proof-resume-inline-links'), ...item.querySelectorAll('.proof-resume-inline-links a')];
		// Each part's place in its entry, and its computed style but for its size.
		const layout = item => parts(item).map(part => ({ left: box(part).left - box(item).left, top: box(part).top - box(item).top }));
		const styles = item => parts(item).map(part => { const css = getComputedStyle(part); return [...css].filter(name => !sizes.includes(name)).map(name => `${name}: ${css.getPropertyValue(name)}`); });
		const [free, bonumark] = items;
		const freeStyles = styles(free), bonumarkStyles = styles(bonumark);
		return {
			js: document.documentElement.classList.contains('js'),
			overflow: document.documentElement.scrollWidth > innerWidth || document.body.scrollWidth > innerWidth,
			items: items.map(item => ({ label: text(item.querySelector('.proof-resume-label')), title: text(item.querySelector('h3')), links: [...item.querySelectorAll('.proof-resume-inline-links a')].map(link => [text(link), link.href]) })),
			partCounts: [parts(free).length, parts(bonumark).length],
			styleDifferences: freeStyles.flatMap((part, index) => part.filter((value, at) => value !== bonumarkStyles[index]?.[at]).map(value => `part ${index}: ${value}`)),
			layout: [layout(free), layout(bonumark)],
			widths: items.map(item => box(item).width),
			lefts: items.map(item => box(item).left),
		};
	};
	const v260Captures = [];
	results.v260 = {};
	for (const width of [1365, 390]) {
		for (const javaScriptEnabled of [true, false]) {
			const mode = javaScriptEnabled ? 'js' : 'nojs';
			const label = `${width} ${javaScriptEnabled ? 'with' : 'without'} JavaScript`;
			const context = await browser.newContext({ viewport: { width, height: 900 }, javaScriptEnabled });
			const page = await context.newPage();
			const problems = [], hosts = new Set();
			page.on('pageerror', error => problems.push(`exception: ${error.message}`));
			page.on('console', message => { if (message.type() === 'error') problems.push(`console: ${message.text()}`); });
			page.on('request', request => { const url = new URL(request.url()); if (!['data:', 'blob:'].includes(url.protocol)) hosts.add(url.host); });
			const load = async route => {
				const response = await page.goto(site(route), { waitUntil: javaScriptEnabled ? 'networkidle' : 'load' });
				assert.equal(response.status(), 200, `${route} must return 200`);
				assert.equal(response.headers()['x-proof-disposable-test-site'], '1', 'Disposable fixture marker required.');
			};
			await load('/');
			const home = await page.evaluate(v260Home);
			if (output && javaScriptEnabled) {
				const file = `v260-follow-${width}.png`;
				await page.locator('.proof-identity-social').screenshot({ path: path.join(output, file) });
				v260Captures.push(file);
			}
			await load('/resume/');
			const resume = await page.evaluate(v260Resume);
			if (output && javaScriptEnabled) {
				const file = `v260-free-country-${width}.png`;
				await page.locator('.proof-resume-work-item').first().screenshot({ path: path.join(output, file) });
				v260Captures.push(file);
			}
			results.v260[`${width}-${mode}`] = { follow: home.links.map(({ text, box }) => ({ text, top: box.top, left: box.left, width: box.width, height: box.height })), resumeWidths: resume.widths };
			check(home.js === javaScriptEnabled && resume.js === javaScriptEnabled && !home.overflow && !resume.overflow, `${label}: the homepage and the résumé ${javaScriptEnabled ? 'run' : 'do not run'} JavaScript and have no horizontal scroll`);
			check(equal(home.links.map(link => link.text), ['Microblog', 'X', 'GitHub', 'LinkedIn', 'YouTube']), `${label}: Follow lists Microblog, X, GitHub, LinkedIn, then YouTube`);
			const [linkedIn, youTube] = home.links.slice(3);
			check(linkedIn.href === 'https://www.linkedin.com/in/lunsfordjim/' && youTube.href === 'https://www.youtube.com/@jimlunsford', `${label}: LinkedIn links Jim's profile and YouTube his channel`);
			check(home.links.every(link => equal(link.style, home.links[0].style)), `${label}: every Follow link, YouTube included, has the same style`);
			check(Math.abs(youTube.box.height - linkedIn.box.height) < 0.5 && home.links.every(link => link.box.left >= home.list.left - 0.5 && link.box.right <= home.list.right + 0.5 && link.box.width > 0), `${label}: YouTube is as tall as LinkedIn, and every link sits inside the list`);
			check(Math.abs(youTube.box.top - linkedIn.box.top) < 0.5 ? youTube.box.left > linkedIn.box.right : youTube.box.top >= linkedIn.box.bottom && Math.abs(youTube.box.left - home.list.left) < 0.5,
				`${label}: YouTube follows LinkedIn ${Math.abs(youTube.box.top - linkedIn.box.top) < 0.5 ? 'on the same row' : 'at the start of the next row'}`);
			check(equal(home.copy.map(copy => copy?.text), identityCopy) && home.copy.filter(Boolean).every(copy => copy.box.left >= home.hero.left - 0.5 && copy.box.right <= home.hero.right + 0.5 && copy.box.height > 0), `${label}: the hero shows no identity line, and the short bio, the whole hero paragraph, inside the hero`);
			check(equal(resume.items.map(item => item.title), ['Free Country', 'Bonumark Stream', 'Legend of the Green Dragon: Resurrection', 'Only Empowerment', 'Proof']), `${label}: Selected Work lists Free Country, Bonumark Stream, Legend of the Green Dragon: Resurrection, Only Empowerment, then Proof`);
			check(equal(resume.items[0], { label: 'Browser Game', title: 'Free Country', links: [['Source Code', 'https://github.com/jimlunsford/freecountry'], ['Project Website', 'https://freecountrygame.com/']] }), `${label}: Free Country is labeled Browser Game, with Source Code and Project Website links`);
			check(resume.partCounts[0] === resume.partCounts[1] && resume.styleDifferences.length === 0, `${label}: Free Country's entry is styled as Bonumark Stream's${resume.styleDifferences.length ? `: ${resume.styleDifferences.slice(0, 5).join('; ')}` : ''}`);
			const [freeLayout, bonumarkLayout] = resume.layout;
			check(freeLayout.every((part, index) => Math.abs(part.left - bonumarkLayout[index].left) < 0.5) && Math.abs(freeLayout[1].top - bonumarkLayout[1].top) < 0.5 && Math.abs(freeLayout[3].top - bonumarkLayout[3].top) < 0.5,
				`${label}: Free Country's label, title, description and links line up as Bonumark Stream's do`);
			check(resume.widths.every(itemWidth => Math.abs(itemWidth - resume.widths[0]) < 0.5) && resume.lefts.every(left => Math.abs(left - resume.lefts[0]) < 0.5), `${label}: every Selected Work entry is ${resume.widths[0].toFixed(1)} pixels wide, in one column`);
			check(problems.length === 0, `${label}: no console errors or exceptions${problems.length ? `: ${problems.join('; ')}` : ''}`);
			check(equal([...hosts], [base.host]), `${label}: every request goes to the disposable site`);
			await context.close();
		}
	}
	results.v260Screenshots = v260Captures;
	for (const [key, state] of Object.entries(results.v260)) {
		console.log(`2.6.0 FOLLOW, ${key}: ${state.follow.map(link => `${link.text} ${link.width.toFixed(1)}x${link.height.toFixed(1)} at ${link.left.toFixed(1)},${link.top.toFixed(1)}`).join('; ')}. Selected Work entries ${state.resumeWidths[0].toFixed(1)}px wide.`);
	}

	// 2.8.0: Build Activity on page one of Projects. The site has no GitHub
	// token, so the block is off and Projects is as above, with no script for
	// it. The proof_fixture_build_activity cookie defines the token, the
	// username and the start date (browser-fixture.php), and the block shows
	// the data the fixture saved from GitHub's answer in
	// tests/build-activity/answer.json: August 2 to December 18, 2026, fetched
	// December 18. At 1440, 390 and 320 pixels, with and without JavaScript:
	// the section between the cards and Project Notes, with the page's section
	// rule, heading, muted text and link styles; a 24 pixel square for each
	// day with 5 pixel gaps, a column per week, Sunday to Saturday, in
	// GitHub's level's color; Mon, Wed and Fri; month names over their
	// weeks; Less and More; the month's three counts beside the graph, or on
	// a phone under it; the Recently Shipped table; then Updated and the
	// profile link. On a phone the graph scrolls sideways inside its own box,
	// which with JavaScript opens on the newest weeks; Recently Shipped's rows
	// stack; and nothing else scrolls sideways, the page included. Screen
	// readers get the graph's summary and each day's date and count, and
	// Recently Shipped as a table at every width. With JavaScript, pointing
	// at a day or moving to it with the keyboard shows its date and count
	// under the graph; without it each day has a tooltip and the graph's box
	// is a tab stop to scroll. Screenshots record the section at each width
	// (device scale 2), the whole page, and the keyboard on the graph.
	const activityLevelColors = ['rgb(236, 236, 231)', 'rgb(132, 185, 243)', 'rgb(51, 140, 237)', 'rgb(27, 100, 190)', 'rgb(14, 61, 126)'];
	const activityLevel = { NONE: 0, FIRST_QUARTILE: 1, SECOND_QUARTILE: 2, THIRD_QUARTILE: 3, FOURTH_QUARTILE: 4 };
	const activityWords = (date, options) => new Date(`${date}T12:00:00Z`).toLocaleDateString('en-US', { timeZone: 'UTC', ...options });
	const activityAnswer = JSON.parse(await readFile(new URL('./build-activity/answer.json', import.meta.url), 'utf8'));
	const activityDays = activityAnswer.data.user.c0.contributionCalendar.weeks.flatMap(week => week.contributionDays)
		.filter(day => day.date >= '2026-08-02' && day.date <= '2026-12-18')
		.map(({ date, contributionCount: count, contributionLevel }) => ({
			date, count, level: activityLevel[contributionLevel],
			text: `${activityWords(date, { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' })}: ${count === 0 ? 'No contributions' : `${count} contribution${count === 1 ? '' : 's'}`}`,
		}));
	const activityBusiest = activityDays.reduce((best, day) => day.count > (best ? best.count : 0) ? day : best, null);
	const activityPrompt = 'Point at a day to see its date and count.';
	const activityExpected = {
		sections: ['proof-projects-header', 'proof-project-cards', 'proof-build-activity', 'proof-project-writing'],
		description: 'Each square is one day since August 2, 2026. Darker means more GitHub contributions that day.',
		summary: `${activityDays.reduce((sum, day) => sum + day.count, 0)} contributions from August 2, 2026 to December 18, 2026. ${activityDays.filter(day => day.count > 0).length} of ${activityDays.length} days had at least one. The busiest day was ${activityWords(activityBusiest.date, { month: 'long', day: 'numeric', year: 'numeric' })}, with ${activityBusiest.count} contributions.`,
		weekdays: ['', 'Mon', '', 'Wed', '', 'Fri', ''],
		months: { 0: 'Aug', 4: 'Sep', 8: 'Oct', 13: 'Nov', 17: 'Dec' },
		legend: ['Less', '', '', '', '', '', 'More'],
		// Active Days: December's days in the graph with a contribution.
		counts: [['34', 'Project Commits in December'], ['7', 'Project Pull Requests Merged in December'], [String(activityDays.filter(day => day.date.startsWith('2026-12-') && day.count > 0).length), 'Active Days in December']],
		head: [['Project', 'col'], ['Latest Shipped', 'col'], ['Date', 'col'], ['Notes', 'col']],
		rows: [
			['Fixture Web Application', 'Fixture Work 69: The Backlog & <Cleanup>', ['2026-12-17', 'Dec 17'], [['Build Notes', site('/tag/fixture-build-notes/'), 'Build Notes: Fixture Web Application']]],
			['Fixture Browser Game', 'Fixture phase 5, prompt 1: the radio net', ['2026-12-07', 'Dec 7'], []],
			['Fixture WordPress Plugin', 'v1.2.0', ['2026-12-05', 'Dec 5'], []],
		],
		updated: ['Updated December 18, 2026. Full History on GitHub', [['Full History on GitHub', 'https://github.com/proof-fixture', 'Full History on GitHub']]],
	};
	const activityState = () => {
		const box = element => element ? element.getBoundingClientRect().toJSON() : null;
		const style = (element, names) => { const css = getComputedStyle(element); return names.map(name => css.getPropertyValue(name)); };
		const text = element => element ? element.textContent.trim() : null;
		const color = value => {
			const probe = document.createElement('span');
			probe.style.color = value;
			document.body.append(probe);
			const rgb = getComputedStyle(probe).color;
			probe.remove();
			return rgb;
		};
		const links = element => [...element.querySelectorAll('a')].map(link => [text(link), link.href, link.getAttribute('aria-label') ?? text(link)]);
		const section = document.querySelector('.proof-build-activity');
		const state = {
			js: document.documentElement.classList.contains('js'),
			overflow: document.documentElement.scrollWidth > innerWidth || document.body.scrollWidth > innerWidth,
			// Every box on the page that scrolls sideways.
			scrollers: [...document.querySelectorAll('body *')].filter(element => /^(auto|scroll)$/.test(getComputedStyle(element).overflowX) && element.scrollWidth > element.clientWidth).map(element => element.className),
			sections: [...document.querySelector('.proof-projects-page').children].map(element => element.classList[0]),
			openToWork: [document.querySelectorAll('[class*="open-to-work"], [id*="open-to-work"], .proof-identity-opportunities').length, document.querySelectorAll('a[href*="phoenix233.com/services"]').length, document.body.textContent],
			scripts: [...document.querySelectorAll('script[src]')].map(script => script.src).filter(src => src.includes('build-activity')),
		};
		if (!section) return state;
		const rule = ['border-top-width', 'border-top-style', 'border-top-color', 'padding-top', 'padding-bottom'];
		const heading = ['font-family', 'font-size', 'font-weight', 'line-height', 'letter-spacing', 'color', 'margin-top'];
		const cards = document.querySelector('.proof-project-cards');
		const writing = document.querySelector('.proof-project-writing');
		const graph = section.querySelector('.proof-build-activity-graph');
		const tableBox = section.querySelector('.proof-build-activity-table');
		const table = tableBox.querySelector('table');
		const readout = section.querySelector('.proof-build-activity-readout');
		const counts = section.querySelector('.proof-build-activity-counts');
		const updated = section.querySelector('.proof-build-activity-updated');
		const description = section.querySelector('.proof-section-heading p');
		const subheading = section.querySelector('h3');
		const probe = document.createElement('span');
		probe.style.cssText = 'position:absolute;visibility:hidden;width:62ch';
		description.append(probe);
		const measure = probe.getBoundingClientRect().width;
		probe.remove();
		return {
			...state,
			theme: { text: color('var(--proof-text)'), secondary: color('var(--proof-secondary)'), muted: color('var(--proof-muted)'), link: color('var(--proof-link)'), soft: color('var(--proof-soft-border)'), rule: color('var(--proof-rule)') },
			boxes: { cards: box(cards), section: box(section), writing: box(writing), graph: box(graph), calendar: box(section.querySelector('.proof-build-activity-calendar')), counts: box(counts), chart: box(section.querySelector('.proof-build-activity-chart')), readout: box(readout), legend: box(section.querySelector('.proof-build-activity-legend')) },
			keyOutsideGraph: !graph.contains(readout) && !graph.contains(section.querySelector('.proof-build-activity-legend')),
			rules: [style(section, rule), style(cards, rule), style(writing, rule)],
			headings: [style(section.querySelector('h2'), heading), style(cards.querySelector('h2'), heading)],
			heading: text(section.querySelector('h2')),
			description: [text(description), ...style(description, ['font-size', 'line-height', 'color', 'margin-top']), box(description).width, measure],
			graph: { role: graph.getAttribute('role'), label: graph.getAttribute('aria-label'), tabindex: graph.getAttribute('tabindex'), overflowX: getComputedStyle(graph).overflowX, scroll: [graph.scrollWidth, graph.clientWidth], scrollLeft: graph.scrollLeft, summary: text(graph.querySelector(':scope > .screen-reader-text')) },
			days: [...section.querySelectorAll('.proof-build-activity-day')].map(day => {
				const area = day.getBoundingClientRect();
				const css = getComputedStyle(day);
				return { date: day.dataset.date, level: Number(day.dataset.level), left: area.left, top: area.top, width: area.width, height: area.height, radius: css.borderTopLeftRadius, background: css.backgroundColor, title: day.getAttribute('title'), text: text(day.querySelector('.screen-reader-text')), tabindex: day.getAttribute('tabindex') };
			}),
			screenReaderOnly: [...section.querySelectorAll('.screen-reader-text')].every(element => { const area = element.getBoundingClientRect(); return area.width <= 1 && area.height <= 1 && getComputedStyle(element).position === 'absolute'; }),
			weekdays: [...section.querySelectorAll('.proof-build-activity-weekdays > span')].map(span => [text(span), box(span), ...style(span.parentElement, ['font-size', 'color'])]),
			months: [...section.querySelectorAll('.proof-build-activity-months > span')].map(span => [text(span), box(span).left, ...style(span.parentElement, ['font-size', 'color'])]),
			legend: [[...section.querySelectorAll('.proof-build-activity-legend > span')].map(span => {
				if (!span.classList.contains('proof-build-activity-swatch')) return [text(span), null];
				const area = span.getBoundingClientRect();
				return [text(span), [area.width, area.height, getComputedStyle(span).backgroundColor, getComputedStyle(span).borderTopLeftRadius]];
			}), ...style(section.querySelector('.proof-build-activity-legend'), ['font-size', 'color'])],
			readout: [text(readout), readout.hidden, getComputedStyle(readout).display, ...style(readout, ['font-size', 'color']), readout.getAttribute('aria-hidden')],
			counts: [...counts.children].map(item => [
				text(item.querySelector('.proof-build-activity-number')), text(item.querySelector('.proof-build-activity-label')),
				style(item, ['border-top-width', 'border-top-style', 'border-top-color', 'padding-top', 'padding-bottom']),
				style(item.querySelector('.proof-build-activity-number'), ['font-size', 'font-weight', 'line-height', 'color']),
				style(item.querySelector('.proof-build-activity-label'), ['font-size', 'line-height', 'color']),
			]),
			cardRule: style(document.querySelector('.proof-project-card'), ['border-top-width', 'border-top-style', 'border-top-color']),
			subheading: [text(subheading), subheading.id, table.getAttribute('role'), table.getAttribute('aria-labelledby'), ...style(subheading, ['font-size', 'line-height'])],
			table: {
				box: [tableBox.getAttribute('role'), tableBox.getAttribute('tabindex'), getComputedStyle(tableBox).overflowX],
				scroll: [tableBox.scrollWidth, tableBox.clientWidth],
				width: table.getBoundingClientRect().width,
				display: getComputedStyle(table).display,
				// The column headers' box: 1 pixel and clipped when the rows stack.
				headBox: [table.tHead.getBoundingClientRect().width, table.tHead.getBoundingClientRect().height, getComputedStyle(table.tHead).clipPath],
				rule: style(table.tBodies[0], ['border-top-width', 'border-top-style', 'border-top-color']),
				// Each row's cells: where each starts, its width, and its text.
				layout: [...table.querySelectorAll('tbody tr')].map(row => [row.getBoundingClientRect().toJSON(), getComputedStyle(row).borderBottomWidth, [...row.children].map(cell => { const area = cell.getBoundingClientRect(); return [area.left, area.top, area.width, area.height, text(cell)]; })]),
				font: style(table, ['font-size', 'line-height']),
				head: [...table.querySelectorAll('thead th')].map(th => [text(th), th.getAttribute('scope'), th.getBoundingClientRect().width, ...style(th, ['font-size', 'font-weight', 'color', 'border-bottom-width', 'border-bottom-style', 'border-bottom-color'])]),
				rows: [...table.querySelectorAll('tbody tr')].map(row => {
					const [head, ...cells] = row.children;
					const time = cells[1].querySelector('time');
					return [text(head), head.tagName, head.getAttribute('scope'), text(cells[0]), time && [time.getAttribute('datetime'), text(time)], links(cells[2]), style(head, ['font-weight', 'color']), cells.map(cell => getComputedStyle(cell).color), getComputedStyle(head).borderBottomWidth];
				}),
				linkColors: [...table.querySelectorAll('a')].map(link => getComputedStyle(link).color),
			},
			updated: [text(updated), links(updated), ...style(updated, ['font-size', 'color']), ...[...updated.querySelectorAll('a')].map(link => getComputedStyle(link).color)],
		};
	};
	// The day with focus: its date, whether it shows its focus ring, the days
	// in the tab order, and whether it is in view inside the graph's box.
	const activityFocus = () => {
		const day = document.activeElement;
		if (!day || !day.classList.contains('proof-build-activity-day')) return null;
		const area = day.getBoundingClientRect();
		const port = day.closest('.proof-build-activity-graph').getBoundingClientRect();
		return {
			date: day.dataset.date, ring: day.matches(':focus-visible') && getComputedStyle(day).outlineStyle !== 'none' && parseFloat(getComputedStyle(day).outlineWidth) > 0,
			tabbable: [...document.querySelectorAll('.proof-build-activity-day')].filter(item => item.tabIndex === 0).map(item => item.dataset.date),
			inView: area.left >= port.left - 0.5 && area.right <= port.right + 0.5,
			readout: document.querySelector('.proof-build-activity-readout').textContent,
			readoutInView: (() => { const shown = document.querySelector('.proof-build-activity-readout').getBoundingClientRect(), page = document.querySelector('.proof-build-activity').getBoundingClientRect(); return shown.width > 0 && shown.left >= Math.max(0, page.left) - 0.5 && shown.right <= Math.min(innerWidth, page.right) + 0.5; })(),
		};
	};
	const activityText = date => activityDays.find(day => day.date === date).text;
	// Recently Shipped as screen readers get it: the roles in the table's
	// accessibility tree, and each one's name, in order.
	const activityTableRoles = tree => tree.split('\n').map(line => line.match(/^\s*- '?(table|rowgroup|row|columnheader|rowheader|cell)(?: "(.*)")?'?:?$/)).filter(Boolean).map(([, role, name = '']) => [role, name]);
	const activityTableExpected = [
		['table', 'Recently Shipped'], ['rowgroup', ''], ['row', activityExpected.head.map(([name]) => name).join(' ')], ...activityExpected.head.map(([name]) => ['columnheader', name]), ['rowgroup', ''],
		...activityExpected.rows.flatMap(([project, shipped, [, date], links]) => [
			['row', [project, shipped, date, ...links.map(([, , name]) => name)].join(' ')], ['rowheader', project], ['cell', shipped], ['cell', date], ['cell', links.map(([, , name]) => name).join(' ')],
		]),
	];
	let activityTableTree = null;
	const activityCaptures = [];
	results.v280 = {};
	{
		const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
		const page = await context.newPage();
		const requested = [];
		page.on('request', request => requested.push(request.url()));
		const response = await page.goto(site('/projects/'), { waitUntil: 'networkidle' });
		assert.equal(response.status(), 200, '/projects/ must return 200');
		assert.equal(response.headers()['x-proof-disposable-test-site'], '1', 'Disposable fixture marker required.');
		const state = await page.evaluate(activityState);
		check(equal(state.sections, ['proof-projects-header', 'proof-project-cards', 'proof-project-writing']) && noOpenToWork(state.openToWork) && state.scripts.length === 0 && !requested.some(url => url.includes('build-activity')),
			'1440 without the token: Project Notes follows the cards, with no Build Activity section, and its script is neither printed nor loaded');
		await context.close();
	}
	for (const width of [1440, 390, 320]) {
		for (const javaScriptEnabled of [true, false]) {
			const mode = javaScriptEnabled ? 'js' : 'nojs';
			const label = `${width} Build Activity ${javaScriptEnabled ? 'with' : 'without'} JavaScript`;
			const context = await browser.newContext({ viewport: { width, height: 900 }, javaScriptEnabled, deviceScaleFactor: javaScriptEnabled ? 2 : 1 });
			await context.addCookies([{ name: 'proof_fixture_build_activity', value: '1', url: base.href }]);
			const page = await context.newPage();
			const problems = [], hosts = new Set();
			page.on('pageerror', error => problems.push(`exception: ${error.message}`));
			page.on('console', message => { if (message.type() === 'error') problems.push(`console: ${message.text()}`); });
			page.on('request', request => { const url = new URL(request.url()); if (!['data:', 'blob:'].includes(url.protocol)) hosts.add(url.host); });
			const response = await page.goto(site('/projects/'), { waitUntil: javaScriptEnabled ? 'networkidle' : 'load' });
			assert.equal(response.status(), 200, '/projects/ must return 200');
			assert.equal(response.headers()['x-proof-disposable-test-site'], '1', 'Disposable fixture marker required.');
			await page.mouse.move(0, 0);
			const state = await page.evaluate(activityState);
			const { theme, boxes, table } = state;
			check(state.js === javaScriptEnabled && !state.overflow && equal(state.scrollers, width === 1440 ? [] : ['proof-build-activity-graph']),
				`${label}: ${javaScriptEnabled ? 'runs' : 'does not run'} JavaScript; the page has no horizontal scroll, and ${width === 1440 ? 'nothing on it scrolls sideways' : 'the one box on it that scrolls sideways is the graph\'s'}`);
			check(equal(state.sections, activityExpected.sections) && Math.abs(boxes.section.top - boxes.cards.bottom) < 0.5 && Math.abs(boxes.writing.top - boxes.section.bottom) < 0.5, `${label}: Build Activity sits between What I Am Building and Project Notes, right below one and above the other`);
			check(noOpenToWork(state.openToWork), `${label}: no part of the homepage's Open to Work section, though its copy is saved`);
			check(state.scripts.length === 1 && state.scripts[0].startsWith(`${site('/wp-content/themes/proof/assets/js/build-activity.js')}?ver=`), `${label}: the page prints the block's script`);
			check(state.rules.every(rule => equal(rule, state.rules[1])) && equal(state.rules[0].slice(0, 3), ['2px', 'solid', theme.rule]), `${label}: the section's rule and padding are the cards' and Project Notes' (${state.rules[0].join(' ')})`);
			check(state.heading === 'Build Activity' && equal(state.headings[0], state.headings[1]), `${label}: the Build Activity heading, styled as What I Am Building (${state.headings[0].slice(1, 4).join(', ')})`);
			const [description, descriptionSize, descriptionLine, descriptionColor, descriptionMargin, descriptionWidth, measure] = state.description;
			check(description === activityExpected.description && equal([descriptionSize, descriptionLine, descriptionColor, descriptionMargin], ['17px', '27.2px', theme.muted, '10px']) && descriptionWidth <= measure + 0.5,
				`${label}: one sentence under the heading says what each square counts, in muted 17 pixel text at most 62 characters wide`);
			check(state.days.length === activityDays.length && state.days.every((day, index) => day.date === activityDays[index].date && day.level === activityDays[index].level && day.text === activityDays[index].text),
				`${label}: ${state.days.length} squares, one per day from August 2 to December 18, 2026, each with GitHub's level and its date and count as text`);
			const [first] = state.days;
			const offset = new Date('2026-08-02T12:00:00Z').getUTCDay();
			check(state.days.every((day, index) => Math.abs(day.width - 24) < 0.01 && Math.abs(day.height - 24) < 0.01 && day.radius === '4px'
				&& Math.abs(day.left - (first.left + Math.floor((offset + index) / 7) * 29)) < 0.5 && Math.abs(day.top - (first.top + ((offset + index) % 7 - offset) * 29)) < 0.5),
				`${label}: 24 pixel squares with 5 pixel gaps, a column per week, Sunday to Saturday`);
			check(state.days.every(day => day.background === activityLevelColors[day.level]) && new Set(state.days.map(day => day.level)).size === 5, `${label}: each square in its level's color, all five shown: ${activityLevelColors.join(', ')}`);
			check(javaScriptEnabled ? state.days.every(day => day.title === null) : state.days.every(day => day.title === day.text), `${label}: ${javaScriptEnabled ? 'no tooltips, since the readout shows the day' : 'each square\'s tooltip gives its date and count'}`);
			check(state.screenReaderOnly && state.graph.role === 'region' && state.graph.label === 'Contribution Graph' && state.graph.summary === activityExpected.summary,
				`${label}: the graph is a region named Contribution Graph, its summary and each day's date and count text for screen readers only: "${state.graph.summary}"`);
			// Without JavaScript each day's tooltip is its text too, so the item is
			// named by it ('listitem "…"') where with JavaScript it holds the text.
			const tree = await page.locator('.proof-build-activity-graph').ariaSnapshot();
			const listItem = /^\s*- (?:listitem: (.*)|'listitem "(.*)"')$/;
			const spoken = tree.split('\n').map(line => line.match(listItem)).filter(Boolean).map(([, text, name]) => name ?? text.replace(/^"(.*)"$/, '$1'));
			const rest = tree.split('\n').filter(line => !listItem.test(line)).join('\n');
			check(rest.startsWith('- region "Contribution Graph"') && rest.includes(activityExpected.summary) && equal(spoken, activityDays.map(day => day.text)) && !/\b(Mon|Wed|Fri|Less|More|Aug|Sep|Oct|Nov|Dec)\b|Point at/.test(rest.replace(activityExpected.summary, '')),
				`${label}: screen readers get the region, its summary and the ${spoken.length} days, each with its date and count; the day and month names, the legend and the readout are hidden from them`);
			const rowCenter = row => first.top + (row - offset) * 29 + 12;
			check(equal(state.weekdays.map(([name]) => name), activityExpected.weekdays) && state.weekdays.every(([, area], row) => Math.abs(area.top + area.height / 2 - rowCenter(row)) < 1 && area.right <= first.left - 4.5),
				`${label}: Mon, Wed and Fri label their rows, left of the squares`);
			const monthNames = Object.fromEntries(state.months.map(([name], week) => [week, name]).filter(([, name]) => name));
			check(state.months.length === Math.ceil((offset + activityDays.length) / 7) && equal(monthNames, activityExpected.months) && state.months.every(([name, left], week) => !name || Math.abs(left - (first.left + week * 29)) < 0.5),
				`${label}: each month's name over the week it starts in: ${Object.entries(monthNames).map(([week, name]) => `${name} over week ${Number(week) + 1}`).join(', ')}`);
			check([...state.weekdays, ...state.months].every(item => item.at(-2) === '13px' && item.at(-1) === theme.muted), `${label}: day and month names in muted 13 pixel text`);
			const [legendItems, legendSize, legendColor] = state.legend;
			check(equal(legendItems.map(([name]) => name), activityExpected.legend) && legendItems.slice(1, 6).every(([, swatch], level) => equal(swatch, [14, 14, activityLevelColors[level], '3px'])) && legendSize === '13px' && legendColor === theme.muted,
				`${label}: Less, the five levels' colors in order, then More`);
			const [readoutText, readoutHidden, readoutDisplay, readoutSize, readoutColor, readoutAria] = state.readout;
			check(readoutAria === 'true' && (javaScriptEnabled ? readoutText === activityPrompt && !readoutHidden && readoutDisplay !== 'none' && readoutSize === '14px' && readoutColor === theme.secondary : readoutHidden && readoutDisplay === 'none'),
				`${label}: ${javaScriptEnabled ? `the readout under the graph says "${readoutText}"` : 'no readout, which needs JavaScript'}`);
			// The readout and legend sit under the graph's scrolling box, outside it,
			// so a phone that scrolls the box to the newest days can still read them.
			const gridBottom = first.top - offset * 29 + 6 * 29 + 24;
			check(state.keyOutsideGraph && boxes.legend.top >= gridBottom + 11.5 && Math.abs(boxes.legend.right - boxes.chart.right) < 0.5 && boxes.chart.right <= boxes.section.right + 0.5
				&& (!javaScriptEnabled || (Math.abs(boxes.readout.left - (width === 1440 ? first.left : boxes.chart.left)) < 0.5 && boxes.readout.top >= gridBottom + 11.5 && boxes.readout.right <= boxes.chart.right + 0.5)),
				`${label}: ${javaScriptEnabled ? 'the readout and the legend sit' : 'the legend sits'} under the graph, outside its scrolling box, ${javaScriptEnabled ? `the readout in line with ${width === 1440 ? 'the first week' : 'the box\'s edge, as the box opens on the newest weeks'}, ` : ''}the legend at the right`);
			check(equal(state.counts.map(([number, name]) => [number, name]), activityExpected.counts), `${label}: the month's counts: ${state.counts.map(([number, name]) => `${number} ${name}`).join(', ')}`);
			check(state.counts.every(([, , rule, number, name]) => equal(rule, [...state.cardRule, '12px', '14px']) && equal(number, ['40px', '700', '44px', theme.text]) && equal(name, ['16px', '22.4px', theme.secondary])),
				`${label}: each count over a thin rule, a project card's, the number large and its label under it`);
			if (width === 1440) {
				check(Math.abs(boxes.counts.top - boxes.calendar.top) < 1 && boxes.counts.left >= boxes.graph.right + 50 && state.graph.scroll[0] <= state.graph.scroll[1] && state.graph.scrollLeft === 0, `${label}: the counts sit beside the graph, which shows every week without scrolling`);
			} else {
				check(boxes.counts.top >= boxes.calendar.bottom + 30 && state.graph.overflowX === 'auto' && state.graph.scroll[0] > state.graph.scroll[1] && boxes.graph.right <= width,
					`${label}: the counts sit under the graph, which scrolls sideways inside its own box (${state.graph.scroll[0]} pixels in ${state.graph.scroll[1]})`);
				// With JavaScript the box opens on the newest weeks: scrolled to its
				// end, December 18 in view. Without it the box stays at its start.
				const newest = state.days.at(-1), end = state.graph.scroll[0] - state.graph.scroll[1];
				check(javaScriptEnabled
					? Math.abs(state.graph.scrollLeft - end) <= 1 && newest.left >= boxes.graph.left - 0.5 && newest.left + newest.width <= boxes.graph.right + 0.5 && first.left < boxes.graph.left
					: state.graph.scrollLeft === 0 && first.left >= boxes.graph.left - 0.5,
					`${label}: the graph's box opens ${javaScriptEnabled ? `on the newest weeks, scrolled to its end (${state.graph.scrollLeft} of ${end} pixels), December 18 in view` : 'at its first week, as no script runs to scroll it'}`);
			}
			check(equal(state.subheading, ['Recently Shipped', 'proof-build-activity-shipped-heading', 'table', 'proof-build-activity-shipped-heading', '21px', '26.25px']) && equal(table.box, [null, null, 'visible']),
				`${label}: Recently Shipped heads the table and names it; the table's box is no region and no tab stop, and does not scroll`);
			check(equal(table.head.map(([name, scope]) => [name, scope]), activityExpected.head)
				&& equal(table.rows.map(([project, tag, scope, shipped, date, links]) => [project, tag, scope, shipped, date, links]), activityExpected.rows.map(([project, shipped, date, links]) => [project, 'TH', 'row', shipped, date, links])),
				`${label}: Recently Shipped is a table with Project, Latest Shipped, Date and Notes column headers, a row per card with a GitHub Source in the cards' order, each led by its project as the row's header`);
			const stacked = width !== 1440;
			check((stacked ? equal(table.rule, ['2px', 'solid', theme.rule]) && equal(table.layout.map(([, border]) => border), ['1px', '1px', '0px'])
				: table.head.every(([, , , ...css]) => equal(css, ['14px', '600', theme.muted, '2px', 'solid', theme.rule])) && equal(table.rows.map(row => row[8]), ['1px', '1px', '0px']))
				&& table.rows.every(row => equal(row[6], ['700', theme.text]) && row[7].every(value => value === theme.secondary)) && equal(table.font, ['16px', '24px']) && table.linkColors.every(value => value === theme.link),
				`${label}: ${stacked ? 'the heavy rule over the rows' : 'muted column headers over the heavy rule'}, project names in bold, the other cells in the secondary color, thin rules between rows and none under the last, links in the theme's link color`);
			const shares = table.head.map(([, , headWidth]) => headWidth / table.width);
			const cells = table.layout.map(([row, , items]) => [row, items.filter(([, , , height]) => height > 0)]);
			if (stacked) {
				// Each row stacks: the project, its latest shipped work, the date and
				// Build Notes, each the row's full width, one under the other. The
				// column headers are for screen readers only.
				check(table.display === 'block' && table.scroll[0] <= table.scroll[1] && table.width <= boxes.section.width + 0.5 && table.headBox[0] <= 1 && table.headBox[1] <= 1 && table.headBox[2] === 'inset(50%)'
					&& cells.every(([row, items]) => items.every(([left, top, cellWidth], index) => Math.abs(left - row.left) < 0.5 && Math.abs(cellWidth - row.width) < 0.5 && (index === 0 || top >= items[index - 1][1] + items[index - 1][3] - 0.5))),
					`${label}: Recently Shipped's rows stack, each ${table.width.toFixed(1)} pixels wide: the project, its latest shipped work, the date, then Build Notes, one under the other; the column headers are for screen readers only, and the table does not scroll sideways`);
			} else {
				check(table.display === 'table' && table.scroll[0] <= table.scroll[1] && shares.every((share, index) => Math.abs(share - [0.3, 0.48, 0.1, 0.12][index]) < 0.02)
					&& cells.every(([, items]) => items.length === 4 && items.every(([left, top], index) => index === 0 || (Math.abs(top - items[0][1]) < 0.5 && left >= items[index - 1][0] + items[index - 1][2] - 0.5))),
					`${label}: the table is ${table.width.toFixed(1)} pixels wide, four columns side by side, ${shares.map(share => (share * 100).toFixed(1)).join(', ')} percent of it`);
			}
			// Screen readers get the same table at every width.
			const tableTree = await page.locator('.proof-build-activity-table table').ariaSnapshot();
			activityTableTree ??= tableTree;
			check(equal(activityTableRoles(tableTree), activityTableExpected) && tableTree === activityTableTree,
				`${label}: screen readers get Recently Shipped as a table, the same at every width: a row of four column headers, then a row per project, its row header and three cells`);
			check(equal(state.updated, [...activityExpected.updated, '14px', theme.muted, theme.link]), `${label}: Updated December 18, 2026, then Full History on GitHub, linking the profile, in the theme's link color`);
			if (output && javaScriptEnabled) {
				// Recently Shipped alone: its heading to the table's last row.
				const shipped = await page.evaluate(() => {
					const top = document.querySelector('.proof-build-activity-subheading').getBoundingClientRect(), bottom = document.querySelector('.proof-build-activity-table').getBoundingClientRect(), section = document.querySelector('.proof-build-activity').getBoundingClientRect();
					return { x: section.left, y: top.top + scrollY - 8, width: section.width, height: bottom.bottom - top.top + 16 };
				});
				for (const [file, shot] of [
					[`projects-build-activity-${width}.png`, () => page.locator('.proof-build-activity').screenshot({ path: path.join(output, `projects-build-activity-${width}.png`) })],
					[`projects-build-activity-table-${width}.png`, () => page.screenshot({ path: path.join(output, `projects-build-activity-table-${width}.png`), fullPage: true, clip: shipped })],
					[`projects-build-activity-page-${width}.png`, () => page.screenshot({ path: path.join(output, `projects-build-activity-page-${width}.png`), fullPage: true, scale: 'css' })],
				]) {
					await shot();
					activityCaptures.push(file);
				}
			}
			const lastLink = page.getByRole('link', { name: 'Source: Fixture WordPress Plugin', exact: true });
			if (javaScriptEnabled) {
				const readout = () => page.locator('.proof-build-activity-readout').textContent();
				const hovered = activityDays[40];
				await page.locator('.proof-build-activity-day').nth(40).hover();
				check(await readout() === hovered.text, `${label}: pointing at ${hovered.date} shows "${hovered.text}" under the graph`);
				await page.mouse.move(0, 0);
				check(await readout() === activityPrompt, `${label}: the pointer gone, the readout asks again`);
				await lastLink.focus();
				await page.keyboard.press('Tab');
				let at = await page.evaluate(activityFocus);
				check(at?.date === '2026-12-18' && at.ring && at.inView && equal(at.tabbable, ['2026-12-18']) && at.readout === activityText('2026-12-18') && at.readoutInView,
					`${label}: Tab from the last project card's links reaches the newest day, December 18, with its focus ring, its date and count in the readout, in view`);
				for (const [key, date] of [['ArrowLeft', '2026-12-11'], ['ArrowUp', '2026-12-10'], ['ArrowDown', '2026-12-11'], ['ArrowRight', '2026-12-18'], ['ArrowRight', '2026-12-18'], ['ArrowDown', '2026-12-18'],
					['Home', '2026-08-02'], ['ArrowUp', '2026-08-02'], ['ArrowLeft', '2026-08-02'], ['ArrowRight', '2026-08-09'], ['End', '2026-12-18']]) {
					await page.keyboard.press(key);
					at = await page.evaluate(activityFocus);
					check(at?.date === date && at.ring && at.inView && equal(at.tabbable, [date]) && at.readout === activityText(date) && at.readoutInView, `${label}: ${key} moves to ${date}, in view in the graph's box, the one day in the tab order, its date and count in the readout, in view`);
				}
				if (output) {
					const file = `projects-build-activity-keyboard-${width}.png`;
					await page.locator('.proof-build-activity-chart').screenshot({ path: path.join(output, file) });
					activityCaptures.push(file);
				}
				await page.keyboard.press('Tab');
				const next = await page.evaluate(() => [document.activeElement.matches('.proof-build-activity-table'), document.activeElement.getAttribute('aria-label'), document.querySelector('.proof-build-activity-readout').textContent]);
				check(equal(next, [false, 'Build Notes: Fixture Web Application', activityPrompt]), `${label}: Tab leaves the graph for the table's Build Notes link, and the readout asks again`);
				await page.keyboard.press('Shift+Tab');
				at = await page.evaluate(activityFocus);
				check(at?.date === '2026-12-18' && at.readout === activityText('2026-12-18'), `${label}: Shift+Tab comes back to the day last chosen`);
			} else {
				await lastLink.focus();
				await page.keyboard.press('Tab');
				const graphFocus = await page.evaluate(() => document.activeElement.matches('.proof-build-activity-graph:focus-visible'));
				check(graphFocus && state.graph.tabindex === '0' && state.days.every(day => day.tabindex === null), `${label}: Tab from the last project card's links reaches the graph's box; no day is a tab stop`);
				if (width !== 1440) {
					await page.keyboard.press('ArrowRight');
					// waitForFunction() polls inside the page, which runs no script
					// here, so the test asks for up to three seconds instead.
					let scrolled = false;
					for (let tries = 0; tries < 30 && !scrolled; tries++) {
						scrolled = await page.evaluate(() => document.querySelector('.proof-build-activity-graph').scrollLeft > 0);
						if (!scrolled) await page.waitForTimeout(100);
					}
					check(scrolled, `${label}: the right arrow key scrolls the graph's box`);
				}
				await page.keyboard.press('Tab');
				check(await page.evaluate(() => document.activeElement.getAttribute('aria-label')) === 'Build Notes: Fixture Web Application', `${label}: Tab leaves the graph's box for the table's Build Notes link`);
			}
			check(problems.length === 0, `${label}: no console errors or exceptions${problems.length ? `: ${problems.join('; ')}` : ''}`);
			check(equal([...hosts], [base.host]), `${label}: every request goes to the disposable site; the browser never asks GitHub`);
			results.v280[`${width}-${mode}`] = { squares: state.days.length, graph: [...state.graph.scroll, state.graph.scrollLeft], counts: [boxes.counts.left, boxes.counts.top], table: [table.width, ...table.scroll], display: table.display, columns: table.head.map(([name, , headWidth]) => [name, headWidth]), rows: table.layout.map(([row]) => row.height) };
			await context.close();
		}
	}
	results.v280Screenshots = activityCaptures;
	for (const [key, state] of Object.entries(results.v280)) {
		console.log(`2.8.0 BUILD ACTIVITY, ${key}: ${state.squares} squares; the graph's box ${state.graph[0]} pixels of content in ${state.graph[1]}, scrolled ${state.graph[2]}; the counts at ${state.counts.map(value => value.toFixed(1)).join(',')}; the table ${state.table[0].toFixed(1)} pixels wide in ${state.table[2]}, ${state.display === 'table' ? `four columns (${state.columns.map(([name, columnWidth]) => `${name} ${columnWidth.toFixed(1)}`).join(', ')})` : `stacked rows ${state.rows.map(height => height.toFixed(1)).join(', ')} pixels tall`}.`);
	}

	// Smooth in-page scrolling only when the reader has not asked for reduced motion.
	for (const reducedMotion of ['no-preference', 'reduce']) {
		const context = await browser.newContext({ viewport: { width: 1365, height: 900 }, reducedMotion });
		const page = await context.newPage();
		await page.goto(article, { waitUntil: 'load' });
		const behavior = await page.evaluate(() => getComputedStyle(document.documentElement).scrollBehavior);
		check(behavior === (reducedMotion === 'reduce' ? 'auto' : 'smooth'), `reduced motion ${reducedMotion}: scroll-behavior is ${behavior}`);
		await context.close();
	}

	// Contact form styles follow the Contact address, not page ID 9. The fixture's
	// forms and plugin-like CSS (including a later per-form rule) are synthetic.
	const formStyles = page => page.evaluate(() => {
		const color = value => {
			const probe = document.createElement('span');
			probe.style.color = value;
			document.body.append(probe);
			const rgb = getComputedStyle(probe).color;
			probe.remove();
			return rgb;
		};
		const style = selector => getComputedStyle(document.querySelector(selector));
		return {
			classes: [...document.body.classList],
			theme: { text: color('var(--proof-text)'), surface: color('var(--proof-surface)'), link: color('var(--proof-link)'), muted: color('var(--proof-muted)') },
			field: style('.ff-el-form-control').borderTopColor,
			danger: style('.ff-default').getPropertyValue('--fluentform-danger').trim(),
			submit: [style('.ff-btn-submit').backgroundColor, style('.ff-btn-submit').color],
			email: style('.noptin-form-field__email').borderTopColor,
		};
	});
	for (const width of [1365, 390]) {
		const context = await browser.newContext({ viewport: { width, height: 900 } });
		const page = await context.newPage();
		const forms = {};
		for (const route of ['/contact-jim-lunsford/', '/form-id-fixture/', '/newsletter-fixture/']) {
			const response = await page.goto(new URL(route, base).href, { waitUntil: 'networkidle' });
			assert.equal(response.status(), 200, `${route} must return 200`);
			assert.equal(response.headers()['x-proof-disposable-test-site'], '1', 'Disposable fixture marker required.');
			forms[route] = await formStyles(page);
		}
		const contact = forms['/contact-jim-lunsford/'];
		const { theme } = contact;
		const submit = page.locator('.ff-btn-submit');
		await page.goto(new URL('/contact-jim-lunsford/', base).href, { waitUntil: 'networkidle' });
		await submit.hover();
		const hover = await submit.evaluate(async element => {
			await Promise.all(element.getAnimations().map(animation => animation.finished));
			return [getComputedStyle(element).backgroundColor, getComputedStyle(element).opacity];
		});
		await page.mouse.move(0, 0);
		const email = page.locator('.noptin-form-field__email');
		await email.focus();
		const focus = await email.evaluate(element => {
			const css = getComputedStyle(element);
			return [element.matches(':focus-visible'), css.outlineStyle, css.outlineWidth, css.outlineColor, css.outlineOffset];
		});
		if (output) await page.locator('.proof-entry-content').screenshot({ path: path.join(output, `contact-forms-${width}.png`) });
		check(contact.classes.includes('proof-contact-page-body') && !contact.classes.includes('page-id-9'), `${width}: Contact gets the form-style class without page ID 9`);
		check(contact.field === theme.muted && contact.email === theme.muted && contact.danger === '#b42318', `${width}: Contact field borders and error color keep the 2.0.18 values`);
		check(contact.submit[0] === theme.text && contact.submit[1] === theme.surface, `${width}: Contact submit colors outrank the later per-form plugin rule`);
		check(hover[0] === theme.link && hover[1] === '1', `${width}: Contact submit hover color`);
		check(JSON.stringify(focus) === JSON.stringify([true, 'solid', '2px', theme.link, '3px']), `${width}: Contact focus outline`);
		check(forms['/form-id-fixture/'].classes.includes('page-id-9') && !forms['/form-id-fixture/'].classes.includes('proof-contact-page-body'), `${width}: page ID 9 alone does not get the Contact class`);
		for (const route of ['/form-id-fixture/', '/newsletter-fixture/']) {
			const other = forms[route];
			check(other.field === 'rgb(218, 219, 221)' && other.email === 'rgb(195, 196, 199)' && other.danger === ''
				&& other.submit[0] === 'rgb(26, 126, 251)' && other.submit[1] === 'rgb(255, 255, 255)', `${width}: ${route} keeps the plugin's own form styles`);
		}
		await context.close();
	}

	const narrow = await browser.newPage({ viewport: { width: 320, height: 720 } });
	const response = await narrow.goto(new URL('/browser-article/', base).href);
	assert.equal(response.status(), 200);
	assert.equal(response.headers()['x-proof-disposable-test-site'], '1');
	const url = 'https://mcp.desktopcommander.app/mcp';
	const link = narrow.getByRole('link', { name: url, exact: true });
	check(await link.getAttribute('href') === url, '320: long article URL retains its destination');
	check(await link.evaluate(el => {
		const bounds = el.parentElement.getBoundingClientRect();
		return [...el.getClientRects()].every(r => r.left >= bounds.left - 1 && r.right <= bounds.right + 1);
	}), '320: every link fragment stays inside its paragraph');
	check(await narrow.locator('html').evaluate(el => el.scrollWidth === el.clientWidth), '320: article fits viewport');
	check(await narrow.locator('pre.fixture-scroll').evaluate(pre => {
		pre.scrollLeft = 50;
		return pre.scrollWidth > pre.clientWidth && pre.scrollLeft > 0
			&& pre.querySelector('a').getClientRects().length === 1;
	}), '320: preformatted example remains one horizontally scrollable line');
	await narrow.close();
	results.result = 'PASS';
	console.log(`PASS: ${results.checks.length} real browser checks (${results.browser}).`);
} finally {
	if (output) await writeFile(path.join(output, 'browser-results.json'), JSON.stringify(results, null, 2) + '\n');
	await browser.close();
}
