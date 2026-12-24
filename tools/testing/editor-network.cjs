/** Keep editor tabs in a dedicated Chromium context so normal checks share the browser's HTTP cache. */
'use strict';

/**
 * Apply the origin policy before each tab's first request. Never route or reload the editor.
 * @since 2026-12-24
 * @param {import('playwright').Browser} browser Chromium with ordered CDP URL patterns.
 * @param {string} base HTTPS site or the isolated IPv4 loopback fixture.
 * @param {object} [options] Set cache to false for a separate stress run.
 * @returns {Promise<object>} Open a monitored tab with newPage(), then close the entire run with close().
 */
async function createEditorRun(browser, base, {cache = true} = {}) {
	const url = new URL(base);
	if (url.username || url.password || !['https:', 'http:'].includes(url.protocol) ||
		(url.protocol === 'http:' && url.hostname !== '127.0.0.1') || !/^[a-z0-9.-]+$/.test(url.hostname) ||
		typeof cache !== 'boolean') {
		throw new Error('Use HTTPS or the local 127.0.0.1 fixture and an explicit boolean cache mode.');
	}
	const context = await browser.newContext({serviceWorkers: 'block'});
	return {
		close: () => context.close(),
		async newPage() {
			const page = await context.newPage();
			try {
				const network = await context.newCDPSession(page);
				await network.send('Network.enable');
				await network.send('Network.setBlockedURLs', {
					urlPatterns: [
						{urlPattern: url.origin + '/*', block: false},
						{urlPattern: '*://*:*/*', block: true},
					],
					// Older Chromium versions that ignore ordered rules must also block the site.
					urls: ['http://*', 'https://*'],
				});
				if (!cache) await network.send('Network.setCacheDisabled', {cacheDisabled: true});
				return monitorEditor(page, url.origin);
			} catch (error) {
				await page.close();
				throw error;
			}
		},
	};
}

/**
 * Distinguish broken dependencies from later JavaScript errors without recording form data or URL queries.
 * @since 2026-12-24
 * @param {import('playwright').Page} page New tab before navigation.
 * @param {string} origin Exact site origin, including the port.
 * @returns {object} Page, health assertion and a passive wait for a completed Yoast analysis.
 */
function monitorEditor(page, origin) {
	const failures = [];
	const httpErrors = new WeakSet();
	let stop;
	const failed = new Promise(resolve => { stop = resolve; });
	function report(problem) {
		failures.push(problem);
		stop();
	}
	function dependency(request, reason) {
		const url = new URL(request.url());
		const type = request.resourceType();
		if (url.origin === origin && ['script', 'stylesheet', 'document'].includes(type)) {
			report(type + ' ' + url.pathname + ' ' + reason);
		}
	}
	page.on('response', response => {
		if (response.status() < 400) return;
		httpErrors.add(response.request());
		dependency(response.request(), 'HTTP ' + response.status());
	});
	page.on('requestfailed', request => {
		if (httpErrors.has(request)) return;
		const code = request.failure()?.errorText.match(/^net::ERR_[A-Z0-9_]+/);
		dependency(request, 'transport ' + (code?.[0] || 'failed'));
	});
	page.on('pageerror', error => {
		const type = ['TypeError', 'SyntaxError', 'ReferenceError', 'RangeError'].includes(error.name) ? error.name : 'Error';
		report('JavaScript ' + type);
	});
	function assertHealthy() {
		if (failures.length) throw new Error('Editor load failed: ' + failures.join(', '));
	}
	return {
		page,
		assertHealthy,
		async waitForAnalysis({after = 0, timeout = 17000} = {}) {
			assertHealthy();
			// A stored score can predate this edit. Wait for Yoast's own completion action.
			const ready = page.waitForFunction(previous => {
				const runs = window.wp?.hooks?.didAction?.('yoast.analysis.refresh');
				return runs > previous && typeof window.YoastSEO?.analysis?.collectData === 'function' && runs;
			}, after, {timeout, polling: 100});
			const result = await Promise.race([ready, failed]);
			assertHealthy();
			return result.jsonValue();
		},
	};
}

module.exports = {createEditorRun};
