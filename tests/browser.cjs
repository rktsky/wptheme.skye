/** Verify actual local WordPress pages in a real browser; all external requests are blocked. */
'use strict';
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const {annotateGitHubError} = require('../tools/testing/github-errors.cjs');
const checkPageColors = require('./browser-palette.cjs');
const assertYoastMedia = require('./browser-yoast.cjs');
const playwright = require(process.env.SKYE_PLAYWRIGHT_MODULE || 'playwright');
const root = path.resolve(__dirname, '..');
const origin = 'http://127.0.0.1:8973';
const data = JSON.parse(fs.readFileSync(path.join(root, '.git/runtime/site-fixture.json'), 'utf8'));
const engine = process.env.SKYE_BROWSER || 'chromium';
const output = path.join(root, '.git/runtime/browser-' + engine);
fs.mkdirSync(output, {recursive: true});

/** Check the actual reference box of the three absolutely positioned icon strokes. */
async function assertNavigationIcon(control, label) {
	const strokes = await control.locator('.skye-navigation-icon').evaluate(icon => {
		const bounds = icon.getBoundingClientRect();
		return Array.from(icon.children, stroke => {
			const box = stroke.getBoundingClientRect();
			return {
				anchored: getComputedStyle(stroke).position === 'absolute' && stroke.offsetParent === icon,
				fits: box.width > 0 && box.height > 0 && box.left >= bounds.left - 1 && box.right <= bounds.right + 1 &&
					box.top >= bounds.top - 1 && box.bottom <= bounds.bottom + 1,
			};
		});
	});
	assert.equal(strokes.length, 3, label + ' has three icon strokes');
	assert.ok(strokes.every(stroke => stroke.anchored && stroke.fits), label + ' positions each stroke inside its own icon: ' + JSON.stringify(strokes));
}

/** Check the delivered controls on both sides of the configured breakpoint in the same tab. */
async function resizeNavigation(page, enhanced, result) {
	const root = page.locator('[data-skye-navigation]');
	const limit = Number(await root.getAttribute('data-skye-navigation-breakpoint'));
	const original = page.viewportSize();
	const opener = root.locator('[data-skye-navigation-open]');
	const desktop = root.locator('.skye-navigation-desktop a[href]').first();
	const summary = root.locator('summary');
	for (const width of [limit - 1, limit, limit - 1, original.width]) {
		await page.setViewportSize({width, height: original.height});
		const wide = width >= limit;
		const control = enhanced ? (wide ? desktop : opener) : summary;
		await control.waitFor({timeout: 5000});
		assert.equal(await page.evaluate(px => matchMedia('(min-width: ' + px + 'px)').matches, limit), wide);
		assert.equal(await opener.isVisible(), enhanced && !wide, 'mobile button at ' + width);
		assert.equal(await desktop.isVisible(), enhanced && wide, 'desktop link at ' + width);
		assert.equal(await summary.isVisible(), !enhanced, 'native disclosure at ' + width);
		result.checks += 4;
		if (!enhanced) {
			await checkNestedLink(root.locator('[data-skye-navigation-fallback]'));
			result.checks++;
		} else if (wide) {
			await root.locator('dialog').waitFor({state: 'hidden'});
			assert.ok(await desktop.evaluate(link => link === document.activeElement), 'desktop focus after closing at the breakpoint');
			result.checks++;
		} else if (width === limit - 1) {
			await opener.press('Enter');
			await root.locator('dialog[open]').waitFor();
		} else {
			await page.keyboard.press('Escape');
			await root.locator('dialog').waitFor({state: 'hidden'});
		}
	}
	result.cases.push({name: 'navigation-resize', enhanced, limit});
}

/** Bootstrap's menu item rule must not squeeze the child into a second column. */
async function checkNestedLink(menu) {
	const child = menu.locator('.sub-menu a').first();
	await child.waitFor({state: 'visible', timeout: 5000});
	assert.ok(await child.evaluate(link => {
		const parent = link.closest('.sub-menu').parentElement.querySelector(':scope > a');
		return link.getBoundingClientRect().top >= parent.getBoundingClientRect().bottom;
	}), 'the child link follows its parent on a separate line');
}

/** Reproduce a project sticky header on the real WordPress page, including the closing transition. */
async function checkStickyNavigation(page, touch, result) {
	const opener = page.locator('[data-skye-navigation-open]');
	const dialog = page.locator('[data-skye-navigation-dialog]');
	for (const size of [100, 200]) {
		const style = await page.addStyleTag({content: `
			html { font-size: ${size}% }
			body > header { position: sticky; top: 0; z-index: 1 }
			.main { min-height: 200vh }
		`});
		if (!touch) await opener.focus();
		const {start, bottom, width} = await page.evaluate(async () => {
			window.scrollTo({top: document.documentElement.scrollHeight, behavior: 'instant'});
			// A synchronous scrollY can precede WebKit's final scroll position.
			await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));
			return {
				start: window.scrollY,
				bottom: document.documentElement.scrollHeight - document.documentElement.clientHeight,
				width: document.body.offsetWidth,
			};
		});
		assert.ok(start > 0 && Math.abs(start - bottom) <= 1, 'expected the footer before opening at ' + size + '%: ' + start + ' of ' + bottom);
		if (touch) await opener.tap();
		else await page.keyboard.press('Enter');
		await dialog.waitFor();
		const {opened, openWidth} = await page.evaluate(() => ({opened: window.scrollY, openWidth: document.body.offsetWidth}));
		assert.equal(openWidth, width, 'the scroll lock must preserve the page width at ' + size + '%');
		assert.ok(Math.abs(opened - start) <= 1, 'opening moved the page at ' + size + '%: ' + start + ' to ' + opened);
		const close = dialog.locator('[data-skye-navigation-close]');
		await close.click({trial: true});
		const brand = await dialog.locator('[data-skye-navigation-brand-for] a').boundingBox();
		const button = await close.boundingBox();
		assert.ok(brand.x + brand.width <= button.x || brand.y + brand.height <= button.y, 'brand and close control must not overlap at ' + size + '%');
		await checkNestedLink(dialog);
		await dialog.evaluate(node => {
			const header = node.closest('header');
			delete window.skyeClosingTop;
			const observer = new MutationObserver(() => {
				if (node.open) window.skyeClosingTop = header.getBoundingClientRect().top;
				observer.disconnect();
			});
			observer.observe(node, {attributes: true, attributeFilter: ['data-skye-navigation-closing']});
		});
		if (touch) await close.tap();
		else await page.keyboard.press('Escape');
		await dialog.waitFor({state: 'hidden'});
		const end = await opener.evaluate(node => ({
			top: window.skyeClosingTop, scroll: window.scrollY, focused: document.activeElement === node,
		}));
		assert.ok(Math.abs(end.top) <= 1, 'sticky header top while closing at ' + size + '%: ' + end.top);
		assert.ok(Math.abs(end.scroll - start) <= 1, 'closing moved the page at ' + size + '%: ' + start + ' to ' + end.scroll);
		assert.ok(end.focused, 'closing returns focus to the opener');
		await opener.click({trial: true});
		await style.evaluate(node => node.remove());
		result.cases.push({name: 'sticky-navigation', size, touch, width, openWidth, bottom, start, opened, end});
		result.checks += 8;
	}
}

async function run() {
	const options = {headless: true};
	if (process.env.SKYE_BROWSER_EXECUTABLE) options.executablePath = process.env.SKYE_BROWSER_EXECUTABLE;
	const browser = await playwright[engine].launch(options);
	const result = {engine, version: browser.version(), platform: process.platform, wordpress: data.wordpress, emulation: [], cases: [], checks: 0};
	try {
		await assertYoastMedia(browser);
		result.cases.push({name: 'yoast-media-changes'});
		result.checks += 8;
		for (const width of [320, 390, 768, 1440]) {
			const context = await browser.newContext({viewport: {width, height: 900}});
			await context.route('**/*', route => route.request().url().startsWith(origin) ? route.continue() : route.abort());
			const page = await context.newPage();
			const errors = [];
			page.on('pageerror', error => errors.push(error.message));
			for (const [name, url, status] of [
				['home', '/', 200], ['page', '/?page_id=' + data.about, 200],
				['child', '/?page_id=' + data.child, 200], ['single', '/?p=' + data.article, 200],
				['long-content', '/?page_id=' + data.longtext, 200], ['blocks', '/?p=' + data.blocks, 200], ['protected', '/?page_id=' + data.protected, 200],
				['search', '/?s=native', 200], ['empty-search', '/?s=zzzNoFixtureMatch', 200],
				['not-found', '/?p=99999999', 404],
			]) {
				const response = await page.goto(origin + url, {waitUntil: 'networkidle'});
				assert.equal(response.status(), status, name + ' native response');
				await page.locator('main#main-content').waitFor();
				assert.equal(await page.locator('h1').count(), 1, name + ' has one main heading');
				const dimensions = await page.evaluate(() => ({width: innerWidth, scroll: document.documentElement.scrollWidth, height: document.querySelector('main').getBoundingClientRect().height}));
				assert.ok(dimensions.scroll <= dimensions.width + 1, name + ' has no horizontal overflow at ' + width);
				assert.ok(dimensions.height > 0, name + ' content remains visible');
				if (width < 1200) {
					const opener = page.locator('[data-skye-navigation-open]');
					assert.ok(await opener.isVisible(), name + ' exposes the default navigation opener at ' + width);
					await assertNavigationIcon(opener, name + ' navigation opener at ' + width);
					result.checks += 3;
				}
				if (name === 'long-content') {
					const title = await page.locator('.page-header h1').evaluate(async heading => {
						await document.fonts.ready;
						const header = heading.closest('.page-header');
						const bounds = header.getBoundingClientRect();
						const style = getComputedStyle(header);
						const range = document.createRange();
						range.selectNodeContents(heading);
						const fragments = Array.from(range.getClientRects()).filter(rect => rect.width > 0 && rect.height > 0);
						return {
							left: bounds.left + parseFloat(style.borderLeftWidth) + parseFloat(style.paddingLeft),
							right: bounds.right - parseFloat(style.borderRightWidth) - parseFloat(style.paddingRight),
							fragments: fragments.map(({left, right, top}) => ({left, right, top})),
						};
					});
					const lines = new Set(title.fragments.map(fragment => Math.round(fragment.top))).size;
					assert.ok(lines >= (width === 320 ? 2 : 1), 'the long title has the required text lines at ' + width);
					assert.ok(title.fragments.every(fragment => fragment.left >= title.left - 1 && fragment.right <= title.right + 1), 'each title line fits its header content area at ' + width + ': ' + JSON.stringify(title));
					result.checks += 2;
				}
				if (name === 'protected') assert.ok(!(await page.locator('main').innerText()).includes('PRIVATE_FIXTURE_MARKER'), 'password-protected content is not exposed');
				if (name === 'blocks') assert.ok((await page.locator('main').innerText()).includes('Previously saved block content still renders.'), 'saved blocks survive classic editor policy');
				result.cases.push({name, width, status: response.status()});
				result.checks += 4;
			}
			await page.goto(origin + '/', {waitUntil: 'networkidle'});
			await checkPageColors(page, width);
			result.checks++;
			await page.screenshot({path: path.join(output, 'home-' + width + '.png'), fullPage: true});
			await page.keyboard.press('Tab');
			assert.equal(await page.locator(':focus').getAttribute('href'), '#main-content', 'skip link is first keyboard action');
			await page.keyboard.press('Enter');
			assert.equal(await page.locator(':focus').getAttribute('id'), 'main-content', 'skip link moves focus to main content');
			if (await page.locator('[data-skye-navigation-open]').isVisible()) {
				const toggle = page.locator('[data-skye-navigation-open]');
				const dialog = page.locator('[data-skye-navigation-dialog]');
				const inlineScroll = await page.evaluate(() => ({html: document.documentElement.style.overflow, body: document.body.style.overflow}));
				await page.evaluate(() => { window.skyeOriginalBrand = document.querySelector('[data-skye-navigation-brand-for]'); });
				await toggle.press('Enter');
				await page.waitForFunction(() => document.querySelector('[data-skye-navigation-dialog]').open);
				assert.equal(await toggle.getAttribute('aria-expanded'), 'true', 'native opener exposes the expanded state');
				assert.equal(await dialog.evaluate(element => element.matches(':modal')), true, 'navigation uses the real native modal top layer');
				assert.equal(await page.locator('.skye-navigation-dialog-links a[href]').first().evaluate(element => document.activeElement === element), true, 'the first actual menu destination receives focus');
				assert.equal(await page.evaluate(() => getComputedStyle(document.documentElement).overflow), 'hidden', 'the actual background is scroll locked');
				assert.equal(await dialog.locator('[data-skye-navigation-brand-for]').evaluate(element => element === window.skyeOriginalBrand), true, 'the same brand node moves into the modal without duplicate IDs');
				await assertNavigationIcon(dialog.locator('[data-skye-navigation-close]'), 'navigation closer at ' + width);
				const destinations = dialog.locator('a[href],button:not([disabled])');
				await destinations.last().focus();
				await page.keyboard.press('Tab');
				assert.equal(await destinations.first().evaluate(element => document.activeElement === element), true, 'Tab wraps within the actual modal');
				await page.keyboard.press('Shift+Tab');
				assert.equal(await destinations.last().evaluate(element => document.activeElement === element), true, 'Shift+Tab wraps within the actual modal');
				await dialog.evaluate(node => Promise.all(node.getAnimations().map(animation => animation.finished)).then(() => true));
				await page.screenshot({path: path.join(output, 'navigation-open-' + width + '.png')});
				await page.keyboard.press('Escape');
				await page.waitForFunction(() => !document.querySelector('[data-skye-navigation-dialog]').open);
				assert.equal(await toggle.evaluate(element => document.activeElement === element), true, 'Escape restores the real opener focus');
				assert.deepEqual(await page.evaluate(() => ({html: document.documentElement.style.overflow, body: document.body.style.overflow})), inlineScroll, 'original inline scroll styles remain byte unchanged');
				assert.equal(await page.evaluate(() => window.skyeOriginalBrand === document.querySelector('[data-skye-navigation-brand-for]') && !document.querySelector('[data-skye-navigation-dialog]').contains(window.skyeOriginalBrand)), true, 'the original brand returns to its exact document position');
				if (width === 390) await resizeNavigation(page, true, result);
				await toggle.click();
				await page.setViewportSize({width: 1440, height: 900});
				await page.waitForFunction(() => !document.querySelector('[data-skye-navigation-dialog]').open);
				assert.equal(await page.locator('.skye-navigation-desktop a[href]').first().evaluate(element => document.activeElement === element), true, 'breakpoint cleanup gives focus to a visible desktop destination');
				await page.setViewportSize({width, height: 900});
				// Changing the page height after a fragment jump can re-anchor the viewport.
				if (width === 390) await checkStickyNavigation(page, false, result);
				await toggle.click();
				await dialog.locator('a[href$="#simple-content"]').click();
				await page.waitForFunction(() => !document.querySelector('[data-skye-navigation-dialog]').open);
				assert.equal(await page.locator('#simple-content').evaluate(element => document.activeElement === element), true, 'native WordPress fragment link arrives at its focused section');
				assert.ok(page.url().endsWith('#simple-content'), 'fragment navigation retains native address/history semantics');
				assert.equal(await page.evaluate(() => { const ids = [...document.querySelectorAll('[id]')].map(element => element.id); return ids.length === new Set(ids).size; }), true, 'desktop, modal and fallback DOM IDs are globally unique');
				result.checks += 17;
			} else if (await page.locator('button[data-bs-toggle="drawer"]').count() && await page.locator('button[data-bs-toggle="drawer"]').isVisible()) {
				const toggle = page.locator('button[data-bs-toggle="drawer"]');
				await page.evaluate(() => {
						window.skyeDrawerShown = false;
						document.querySelector('#skye-navigation').addEventListener('shown.bs.drawer', () => { window.skyeDrawerShown = true; }, {once: true});
					});
					await toggle.click();
				await page.waitForFunction(() => window.skyeDrawerShown);
				await page.keyboard.press('Escape');
				await page.waitForFunction(() => !document.querySelector('#skye-navigation').open);
					await page.locator('#skye-navigation').waitFor({state: 'hidden'});
				assert.equal(await page.locator(':focus').getAttribute('data-bs-toggle'), 'drawer', 'native drawer restores opener focus');
				result.checks += 3;
			} else {
				const tops = await page.locator('nav .navbar-nav > li').evaluateAll(items => items.map(item => item.getBoundingClientRect().top));
					assert.ok(Math.max(...tops) - Math.min(...tops) < 2, 'desktop top-level navigation shares a row');
					const menu = page.locator('button[data-bs-toggle="menu"]').first();
				await menu.click();
				await page.waitForFunction(() => document.querySelector('button[data-bs-toggle="menu"]').getAttribute('aria-expanded') === 'true');
				await page.keyboard.press('Escape');
				await page.waitForFunction(() => document.querySelector('button[data-bs-toggle="menu"]').getAttribute('aria-expanded') === 'false');
				result.checks += 2;
			}
			assert.deepEqual(errors, [], 'no browser JavaScript errors');
			await page.screenshot({path: path.join(output, 'after-keyboard-' + width + '.png'), fullPage: true});
			const resources = await page.evaluate(() => performance.getEntriesByType('resource').filter(item => item.name.includes('/themes/skye/dist/')).map(item => ({url: item.name, bytes: item.decodedBodySize, transfer: item.transferSize})));
			assert.equal(new Set(resources.map(item => item.url)).size, resources.length, 'owned resources do not duplicate a URL');
			result.cases.push({name: 'resources', width, resources});
			result.checks += 4;
			await context.close();
		}
		const nojs = await browser.newContext({javaScriptEnabled: false, viewport: {width: 390, height: 844}, reducedMotion: 'reduce'});
		await nojs.route('**/*', route => route.request().url().startsWith(origin) ? route.continue() : route.abort());
		const page = await nojs.newPage();
		await page.goto(origin + '/', {waitUntil: 'networkidle'});
		const fallback = page.locator('[data-skye-navigation-fallback]');
		const summary = fallback.locator('summary');
		await assertNavigationIcon(summary, 'closed no-JavaScript navigation summary');
		await summary.press('Enter');
		assert.ok(await fallback.getByRole('link').count() >= 4, 'opened native no-JS navigation exposes every destination');
		await assertNavigationIcon(summary, 'open no-JavaScript navigation summary');
		await resizeNavigation(page, false, result);
		await page.screenshot({path: path.join(output, 'no-js-navigation-open-390.png'), fullPage: true});
		const childLink = fallback.locator('.sub-menu').getByRole('link', {name: 'A child page', exact: true});
		await childLink.click({timeout: 5000});
		await page.waitForURL(url => url.searchParams.get('page_id') === String(data.child), {timeout: 5000});
		await page.getByRole('main').getByRole('heading', {name: 'A child page', exact: true, level: 1}).waitFor();
		result.cases.push({name: 'no-js-mobile-submenu', width: 390, destination: page.url()});
		await page.screenshot({path: path.join(output, 'no-js-submenu-destination-390.png'), fullPage: true});
		await page.goto(origin + '/', {waitUntil: 'networkidle'});
		await fallback.locator('summary').click();
		await fallback.getByRole('link', {name: 'About the fixture', exact: true}).click();
		assert.ok(page.url().includes('page_id=' + data.about), 'no-JS parent navigation works');
		await page.screenshot({path: path.join(output, 'no-js-390.png'), fullPage: true});
		result.checks += 8;
		await nojs.close();
		const nojsDesktop = await browser.newContext({javaScriptEnabled: false, viewport: {width: 1440, height: 900}});
		await nojsDesktop.route('**/*', route => route.request().url().startsWith(origin) ? route.continue() : route.abort());
		const nojsDesktopPage = await nojsDesktop.newPage();
		await nojsDesktopPage.goto(origin + '/', {waitUntil: 'networkidle'});
		await nojsDesktopPage.locator('[data-skye-navigation-fallback] summary').click();
		await nojsDesktopPage.locator('.skye-navigation-fallback-links a').filter({hasText: 'A child page'}).click();
		assert.ok(nojsDesktopPage.url().includes('page_id=' + data.child), 'desktop without JavaScript preserves the nested native destination');
		await nojsDesktop.close();
		result.checks++;
		const failedNavigation = await browser.newContext({viewport: {width: 390, height: 844}});
		await failedNavigation.route('**/*', route => {
			const url = route.request().url();
			return url.startsWith(origin) && !/\/mobile-navigation-[a-f0-9]+\.js/.test(url) ? route.continue() : route.abort();
		});
		const failedPage = await failedNavigation.newPage();
		await failedPage.goto(origin + '/', {waitUntil: 'networkidle'});
		await failedPage.locator('[data-skye-navigation-fallback] summary').click();
		assert.ok(await failedPage.locator('.skye-navigation-fallback-links a').first().isVisible(), 'a failed navigation script retains the working native details fallback');
		await failedPage.locator('.skye-navigation-fallback-links a').filter({hasText: 'About the fixture'}).first().click();
		assert.ok(failedPage.url().includes('page_id=' + data.about), 'the actual fallback destination works when JavaScript enhancement fails');
		await failedNavigation.close();
		const reduced = await browser.newContext({viewport: {width: 390, height: 844}, reducedMotion: 'reduce'});
		await reduced.route('**/*', route => route.request().url().startsWith(origin) ? route.continue() : route.abort());
		const reducedPage = await reduced.newPage();
		await reducedPage.goto(origin + '/', {waitUntil: 'networkidle'});
		await reducedPage.locator('[data-skye-navigation-open]').click();
		assert.equal(await reducedPage.locator('[data-skye-navigation-dialog]').evaluate(element => getComputedStyle(element).animationName), 'none', 'the real reduced-motion stylesheet suppresses navigation animation');
		await reducedPage.keyboard.press('Escape');
		await reducedPage.waitForFunction(() => !document.querySelector('[data-skye-navigation-dialog]').open);
		await reduced.close();
		result.checks += 4;
		if (engine !== 'firefox') {
			const mobile = await browser.newContext({viewport: {width: 390, height: 844}, isMobile: true, hasTouch: true, deviceScaleFactor: 3});
			await mobile.route('**/*', route => route.request().url().startsWith(origin) ? route.continue() : route.abort());
			const touch = await mobile.newPage();
			await touch.goto(origin + '/', {waitUntil: 'networkidle'});
			await touch.tap('[data-skye-navigation-open]');
			await touch.waitForFunction(() => document.querySelector('[data-skye-navigation-dialog]').open);
			await touch.tap('[data-skye-navigation-close]');
			await touch.locator('#skye-navigation').waitFor({state: 'hidden'});
			await checkStickyNavigation(touch, true, result);
			await touch.setViewportSize({width: 844, height: 390});
			assert.ok(await touch.locator('[data-skye-navigation-open]').isVisible(), 'landscape emulation retains the native navigation control');
			await touch.screenshot({path: path.join(output, 'touch-landscape.png'), fullPage: true});
			result.emulation.push({kind: 'browser touch emulation, no physical device or Safari claim', portrait: '390x844', landscape: '844x390'});
			result.checks += 3;
			await mobile.close();
		}
		for (const url of ['/wp-content/themes/skye/.git/config', '/wp-content/themes/skye/tests/security.php', '/wp-content/themes/skye/tools/coding-standards/check.php', '/wp-config.php']) {
			const response = await fetch(origin + url);
			assert.equal(response.status, 404, 'development path is blocked by test server: ' + url);
			result.checks++;
		}
		fs.writeFileSync(path.join(output, 'result.json'), JSON.stringify(result, null, 2) + '\n');
		console.log(JSON.stringify({status: 'pass', ...result}, null, 2));
	} finally {
		await browser.close();
	}
}
run().catch(error => {
	console.error(error);
	annotateGitHubError(error);
	process.exitCode = 1;
});
