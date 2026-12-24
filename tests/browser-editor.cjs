/** Exercise the compiled editor bridge with native WordPress hooks, two local origins and actual network failures. */
'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const http = require('node:http');
const path = require('node:path');
const {chromium} = require(process.env.SKYE_PLAYWRIGHT_MODULE || 'playwright');
const {createEditorRun} = require('../tools/testing/editor-network.cjs');

const root = path.resolve(__dirname, '..');
const site = fs.realpathSync(process.env.SKYE_SITE_ROOT || path.join(root, '.git/runtime/site/wordpress'));
assert.ok(site.startsWith(path.join(root, '.git/runtime') + path.sep), 'Only load assets from the disposable site.');
const assets = JSON.parse(fs.readFileSync(path.join(root, 'dist/assets.json'), 'utf8'));
const scripts = new Map([
	['/hooks.js', path.join(site, 'wp-includes/js/dist/hooks.min.js')],
	['/jquery.js', path.join(site, 'wp-includes/js/jquery/jquery.min.js')],
	['/bridge.js', path.join(root, 'dist', assets['yoast-analysis.js'])],
	['/source.js', path.join(root, 'dist', assets['content-sources-yoast.js'])],
]);

/** Use a distinct random port per origin so even a same-host exception is observable. */
async function listen(handler) {
	const server = http.createServer(handler);
	await new Promise((resolve, reject) => server.once('error', reject).listen(0, '127.0.0.1', resolve));
	return {origin: 'http://127.0.0.1:' + server.address().port, close: () => server.close()};
}

/** Check the configured browser against both cache modes before diagnosing intentionally broken pages. */
async function run() {
	let contacts = 0;
	let loads = 0;
	const outside = await listen((request, response) => {
		contacts++;
		response.end();
	});
	const local = await listen((request, response) => {
		const url = new URL(request.url, 'http://127.0.0.1');
		if (scripts.has(url.pathname)) {
			if (url.pathname === '/bridge.js') loads++;
			response.writeHead(200, {'Content-Type': 'application/javascript', 'Cache-Control': 'public, max-age=300'});
			return response.end(fs.readFileSync(scripts.get(url.pathname)));
		}
		if (url.pathname === '/redirect') {
			response.writeHead(302, {Location: outside.origin + '/redirected'});
			return response.end();
		}
		if (url.pathname === '/lost.js') return response.destroy();
		if (url.pathname === '/missing.js' || url.pathname === '/missing.css') {
			response.writeHead(404);
			return response.end();
		}
		response.writeHead(200, {'Content-Type': 'text/html', 'Cache-Control': 'no-store'});
		if (url.pathname === '/broken') {
			return response.end('<input id="yoast_wpseo_content_score" value="90"><script>window.YoastSEO={analysis:{collectData(){throw Error()}}}</script>');
		}
		if (url.pathname === '/errors') {
			return response.end('<script src="/missing.js?secret=1"></script><script>missingDependency()</script>' +
				'<link rel="stylesheet" href="/missing.css?secret=2"><script src="/lost.js?secret=3"></script>');
		}
		const version = url.pathname === '/changed' ? 2 : 1;
		response.end(`<form id="post"><div data-skye-content-source-panel="builder">
			<div class="acf-field-image"><input type="hidden"></div></div></form>
			<script src="/hooks.js"></script><script src="/jquery.js"></script>
			<script>
				window.SkyeYoastAnalysisConfig = {id: 'media'};
				window.SkyeContentSources = {getSource: () => 'builder'};
				window.YoastSEO = {analysis: {worker: {}, collectData() { throw Error('Manual analysis'); }}, app: {
					registerPlugin() {}, registerModification() {},
					pluginReloaded() { wp.hooks.doAction('yoast.analysis.refresh'); }
				}};
			</script>
			<script src="/bridge.js?ver=${version}"></script><script src="/source.js"></script>
			<img src="${outside.origin}/pixel"><img src="/redirect">`);
	});
	let browser;
	try {
		browser = await chromium.launch({executablePath: process.env.SKYE_BROWSER_EXECUTABLE || undefined});
		await assert.rejects(createEditorRun(browser, 'http://example.org'), /HTTPS/);
		for (const cache of [true, false]) {
			const editor = await createEditorRun(browser, local.origin, {cache});
			const initial = loads;
			try {
				for (const [index, route] of ['/one', '/two', '/changed'].entries()) {
					const tab = await editor.newPage();
					const blocked = [];
					tab.page.on('requestfailed', request => {
						const url = new URL(request.url());
						if (url.origin === outside.origin) blocked.push(url.pathname);
					});
					await tab.page.goto(local.origin + route);
					const first = await tab.waitForAnalysis();
					assert.equal(first, 1);
					await tab.page.evaluate(() => jQuery('.acf-field-image input').val(42).trigger('change'));
					assert.equal(await tab.waitForAnalysis({after: first}), 2);
					tab.assertHealthy();
					assert.deepEqual(blocked.sort(), ['/pixel', '/redirected']);
					assert.equal(contacts, 0);
					assert.equal(loads - initial, (cache ? [1, 1, 2] : [1, 2, 3])[index]);
					await tab.page.close();
				}
				// Two editors opened together can reuse the warmed bundle only in the normal run.
				const warm = loads;
				await Promise.all(['/left', '/right'].map(async route => {
					const tab = await editor.newPage();
					await tab.page.goto(local.origin + route);
					await tab.waitForAnalysis();
					await tab.page.close();
				}));
				assert.equal(loads - warm, cache ? 0 : 2);
				assert.equal(contacts, 0);
				const tab = await editor.newPage();
				await tab.page.goto(local.origin + '/broken');
				await assert.rejects(tab.waitForAnalysis({timeout: 300}), {name: 'TimeoutError'});
				tab.assertHealthy();
				const pending = assert.rejects(tab.waitForAnalysis({timeout: 3000}), /script \/missing\.js HTTP 404/);
				await tab.page.evaluate(() => {
					const script = document.createElement('script');
					script.src = '/missing.js?secret=4';
					document.head.append(script);
				});
				await pending;
				await tab.page.close();
				const broken = await editor.newPage();
				await broken.page.goto(local.origin + '/errors');
				await assert.rejects(broken.waitForAnalysis(), error => {
					assert.match(error.message, /script \/missing\.js HTTP 404, .*JavaScript ReferenceError/);
					assert.match(error.message, /stylesheet \/missing.css HTTP 404/);
					assert.match(error.message, /script \/lost.js transport net::ERR_/);
					assert.doesNotMatch(error.message, /secret|missingDependency|missing.js transport/);
					return true;
				});
			} finally {
				await editor.close();
			}
		}
		console.log('Chromium', browser.version(), 'editor checks passed with and without HTTP cache.');
	} finally {
		await browser?.close();
		local.close();
		outside.close();
	}
}
run().catch(error => {
	console.error(error);
	process.exitCode = 1;
});
