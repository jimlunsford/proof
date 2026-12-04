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
			for (let count = 0; count < 30 && !await focused(searchToggle); count++) {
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
			for (let count = 0; count < 30; count++) {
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

		for (const [name, route] of [['home', '/'], ['projects', '/projects/'], ['article', process.env.PROOF_TEST_ARTICLE_PATH || '/browser-article/']]) {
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
				check(order.indexOf('Start Here') >= 0 && order.indexOf('Published Books') === order.indexOf('Start Here') + 1 && order.indexOf('Latest Work') === order.indexOf('Published Books') + 1, `${width}: Start Here, Published Books, Latest Work order preserved`);
			}
		}
		check(errors.length === 0, `${width}: no browser JavaScript exceptions`);
		await context.close();
	}

	// 2.0.23: without JavaScript, and when navigation.js fails to load, the menu is a
	// row of links in the masthead's normal flow that covers nothing.
	const article = new URL(process.env.PROOF_TEST_ARTICLE_PATH || '/browser-article/', base).href;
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
		const nav = box('.proof-primary-nav'), header = box('.proof-masthead'), title = box('main h1'), paragraph = box('.proof-entry-content > p');
		return {
			js: document.documentElement.classList.contains('js'),
			position: getComputedStyle(document.querySelector('.proof-primary-nav')).position,
			inMasthead: !!nav && !!header && nav.bottom <= header.bottom + 0.5,
			titleBelowMasthead: !!title && !!header && title.top >= header.bottom,
			coversTitle: overlaps(nav, title),
			coversParagraph: overlaps(nav, paragraph),
			controls: ['.proof-menu-toggle', '.proof-nav-search-link'].filter(shown),
			links: [...document.querySelectorAll('.proof-primary-nav a')].filter(link => link.getClientRects().length).map(link => [link.textContent.trim(), link.href]),
			overflow: document.documentElement.scrollWidth > innerWidth,
		};
	});
	const plainLinks = JSON.stringify([['Home', '/'], ['Projects', '/projects/'], ['Books', '/books/'], ['Search', '/?s=']].map(([text, route]) => [text, new URL(route, base).href]));
	for (const width of [1365, 390]) {
		for (const mode of ['nojs', 'jsfail']) {
			const context = await browser.newContext({ viewport: { width, height: 900 }, javaScriptEnabled: mode === 'jsfail' });
			const page = await context.newPage();
			if (mode === 'jsfail') await page.route(/\/assets\/js\/navigation\.js/, route => route.abort());
			const response = await page.goto(article, { waitUntil: 'load' });
			assert.equal(response.status(), 200, 'Article must return 200');
			assert.equal(response.headers()['x-proof-disposable-test-site'], '1', 'Disposable fixture marker required.');
			const layout = await masthead(page);
			check(!layout.js, `${width} ${mode}: no js class`);
			check(layout.position === 'static' && layout.inMasthead && layout.titleBelowMasthead, `${width} ${mode}: menu sits in the masthead's normal flow`);
			check(!layout.coversTitle && !layout.coversParagraph, `${width} ${mode}: menu covers neither the title nor the first paragraph`);
			check(layout.controls.length === 0, `${width} ${mode}: JavaScript-only Menu and Search buttons are hidden`);
			check(JSON.stringify(layout.links) === plainLinks, `${width} ${mode}: menu links and a plain Search link are visible`);
			check(!layout.overflow, `${width} ${mode}: no horizontal overflow`);
			if (output) await page.screenshot({ path: path.join(output, `article-${mode}-${width}.png`) });
			await context.close();
		}
		// With JavaScript, the closed menu and its overlay are unchanged (interaction checks above).
		const context = await browser.newContext({ viewport: { width, height: 900 } });
		const page = await context.newPage();
		await page.goto(article, { waitUntil: 'networkidle' });
		const closed = await masthead(page);
		check(closed.js && closed.position === 'absolute' && closed.links.length === 0 && JSON.stringify(closed.controls) === JSON.stringify(['.proof-menu-toggle']), `${width} js: menu starts closed behind the Menu button`);
		if (output) await page.screenshot({ path: path.join(output, `article-js-${width}.png`) });
		await page.locator('.proof-menu-toggle').click();
		const open = await masthead(page);
		check(open.position === 'absolute' && JSON.stringify(open.links) === JSON.stringify(JSON.parse(plainLinks).slice(0, 3)) && open.inMasthead === false, `${width} js: Menu opens the overlay menu`);
		if (output) await page.screenshot({ path: path.join(output, `article-js-menu-open-${width}.png`) });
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
