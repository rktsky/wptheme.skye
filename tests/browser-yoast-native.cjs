/** Verify Yoast's own analysis signal in the Classic Editor on two disposable pages per cache mode. */
'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {chromium} = require(process.env.SKYE_PLAYWRIGHT_MODULE || 'playwright');
const {createEditorRun} = require('../tools/testing/editor-network.cjs');

const root = path.resolve(__dirname, '..', '.git/runtime');
const site = fs.realpathSync(process.env.SKYE_SITE_ROOT);
assert.ok(site.startsWith(root + path.sep));
const marker = JSON.parse(fs.readFileSync(path.join(site, '../.skye-disposable.json'), 'utf8'));
assert.equal(marker.yoast, true);
assert.equal(marker.stage, 'ready');
assert.equal(marker.root, path.dirname(site));
const output = fs.realpathSync(marker.fixture_output);
assert.ok(output.startsWith(root + path.sep));
const fixture = JSON.parse(fs.readFileSync(output, 'utf8'));
const origin = 'http://127.0.0.1:8973';
assert.equal(fixture.base_url, origin);
assert.equal(fixture.site_root, site);

/** Use only the synthetic local account installed by site-fixture.php. */
async function login(editor) {
	const {page, assertHealthy} = await editor.newPage();
	await page.goto(origin + '/wp-login.php');
	await page.locator('#user_login').fill('skye_fixture');
	await page.locator('#user_pass').fill('isolated-fixture-password');
	await Promise.all([
		page.waitForURL(url => url.origin === origin && url.pathname.startsWith('/wp-admin/')),
		page.locator('#wp-submit').click(),
	]);
	// The fixture router serves /wp-admin/ through index.php at the site root.
	// Request the dashboard file so Yoast can finish its one-time welcome redirect.
	await page.goto(origin + '/wp-admin/index.php');
	await page.locator('#wpadminbar').waitFor();
	assertHealthy();
	await page.close();
}

/** The second page must execute the same Yoast script even when it needs no transfer. */
async function checkPages(browser, cache) {
	const editor = await createEditorRun(browser, origin, {cache});
	try {
		await login(editor);
		for (const id of [fixture.home, fixture.about]) {
			const tab = await editor.newPage();
			const {page} = tab;
			await page.goto(origin + '/wp-admin/post.php?post=' + id + '&action=edit&classic-editor');
			tab.assertHealthy();
			assert.equal(new URL(page.url()).pathname, '/wp-admin/post.php');
			assert.equal(await page.locator('#post_ID').inputValue(), String(id));
			await tab.waitForAnalysis();
			const transfers = await page.evaluate(() => performance.getEntriesByType('resource')
				.filter(entry => new URL(entry.name).pathname === '/wp-content/plugins/wordpress-seo/js/dist/post-edit.js')
				.map(entry => ({cached: entry.transferSize === 0, loaded: entry.decodedBodySize > 0})));
			assert.deepEqual(transfers, [{cached: cache && id === fixture.about, loaded: true}]);
			tab.assertHealthy();
			await page.close();
		}
	} finally {
		await editor.close();
	}
}

async function run() {
	const browser = await chromium.launch({executablePath: process.env.SKYE_BROWSER_EXECUTABLE || undefined});
	try {
		await checkPages(browser, true);
		await checkPages(browser, false);
		console.log('Yoast completed its own analysis on both pages in both cache modes.');
	} finally {
		await browser.close();
	}
}
run().catch(error => {
	console.error(error);
	process.exitCode = 1;
});
