/** Real Chromium acceptance against an explicitly disposable local WP fixture. */
import assert from 'node:assert/strict';
import { mkdir, writeFile } from 'node:fs/promises';
import path from 'node:path';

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
// 2.1.0: The Work's Browse all writing index for the fixture's categories.
const writingIndex = [['Articles', '6 posts', 'articles'], ['Notes', '4 posts', 'notes'], ['Discipline Dispatch', '3 posts', 'discipline-dispatch'], ['Recovery Standards', '3 posts', 'recovery-standards'], ['Recovery Beyond AA', '2 posts', 'recovery-beyond-aa'], ['Law Enforcement & Corrections', '1 post', 'law-enforcement-corrections']]
	.map(([name, count, slug]) => [name, count, new URL(`/category/${slug}/`, base).href]);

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
			}
			if (name === 'home') {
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
				const order = await page.locator('.proof-identity-section > .proof-identity-section-heading > h2').allTextContents();
				check(order.indexOf('Start Here') >= 0 && order.indexOf('Published Books') === order.indexOf('Start Here') + 1 && order.indexOf('Latest Writing') === order.indexOf('Published Books') + 1, `${width}: Start Here, Published Books, Latest Writing order preserved`);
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
				// 2.1.0: Browse all writing sits between Start Here and the problem routes,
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
				check(start >= 0 && index.sections[start + 1] === 'proof-work-browse' && index.sections[start + 2] === 'proof-home-problems', `${width}: Browse all writing follows Start Here and precedes the problem routes`);
				check(index.heading === 'Browse all writing', `${width}: Browse all writing has its h2 heading`);
				check(JSON.stringify(index.cards) === JSON.stringify(writingIndex), `${width}: Browse all writing lists categories with published posts and their counts, most first, then by name`);
				check(!index.cards.some(([category]) => ['Projects', 'Empty fixture category'].includes(category)), `${width}: Browse all writing leaves out Projects and the empty category`);
				check(index.columns[0] && index.columns[0] === index.columns[1], `${width}: Browse all writing uses the problem routes' card grid (${index.columns[0]})`);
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
	const flatLinks = [['Writing', '/the-work/'], ['Books & Frameworks', '/books/'], ['Projects', '/projects/'], ['About', '/about-jim-lunsford-discipline/'], ['Work With Jim', '/work-with-jim/']].map(([text, route]) => [text, new URL(route, base).href]);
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
