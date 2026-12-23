/** Exercise jQuery-only ACF changes against both compiled Skye scripts without loading optional plugins. */
'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

/**
 * Observe Yoast's reload signal so a forced analysis cannot hide a missing media change.
 * @since 2026-12-24
 * @param {import('playwright').Browser} browser Current browser in the WordPress test matrix.
 * @returns {Promise<void>} Rejects on a missing, duplicate or unrelated reload.
 */
module.exports = async function assertYoastMedia(browser) {
	const root = path.resolve(__dirname, '..');
	const runtime = path.join(root, '.git/runtime');
	const site = fs.realpathSync(process.env.SKYE_SITE_ROOT || path.join(runtime, 'site/wordpress'));
	assert.ok(site.startsWith(runtime + path.sep), 'Load jQuery from the disposable WordPress site.');
	const assets = JSON.parse(fs.readFileSync(path.join(root, 'dist/assets.json'), 'utf8'));
	const page = await browser.newPage();
	const errors = [];
	page.on('pageerror', error => errors.push(error.message));
	try {
		await page.setContent('<form id="post"><div data-skye-content-source-panel="builder"></div></form>');
		await page.addScriptTag({path: path.join(site, 'wp-includes/js/jquery/jquery.min.js')});
		await page.clock.install();
		await page.clock.pauseAt(Date.now() + 60000);
		await page.evaluate(() => {
			window.reloads = [];
			window.source = 'builder';
			window.SkyeContentSources = {getSource: () => window.source};
			window.SkyeYoastAnalysisConfig = {id: 'media'};
			window.YoastSEO = {analysis: {worker: {}}, app: {
				registerPlugin() {},
				registerModification() {},
				pluginReloaded(name) { window.reloads.push(name); },
			}};
		});
		for (const script of ['yoast-analysis.js', 'content-sources-yoast.js']) {
			await page.addScriptTag({path: path.join(root, 'dist', assets[script])});
		}
		await page.clock.runFor(250);
		assert.deepEqual(await page.evaluate(() => window.reloads.splice(0)), ['SkyeAnalysis-media'], 'initial analysis finished');
		await page.evaluate(() => {
			jQuery('[data-skye-content-source-panel]').append(`
				<div class="layout">
					<div class="acf-field-image"><input type="hidden"><input type="text"></div>
					<div class="acf-field-gallery"><input type="hidden"><input type="hidden"></div>
					<div class="acf-field-text"><input type="hidden"></div>
				</div>`);
		});
		for (const kind of ['image', 'gallery']) {
			for (const value of ['37', '']) {
				await page.evaluate(({kind, value}) => {
					jQuery('.acf-field-' + kind + ' input[type="hidden"]').val(value).trigger('change');
				}, {kind, value});
				await page.clock.runFor(250);
				assert.deepEqual(await page.evaluate(() => window.reloads.splice(0)), ['SkyeAnalysis-media'],
					kind + (value ? ' selection' : ' removal') + ' triggers one reload');
			}
		}
		await page.evaluate(() => {
			const row = jQuery('.layout');
			row.clone().appendTo('#post').find('input').trigger('change');
			row.clone().addClass('acf-clone').insertAfter(row).find('input').trigger('change');
			row.find('.acf-field-text input, input[type="text"]').trigger('change');
			window.source = 'editor';
			row.find('input').trigger('change');
			window.SkyeContentSources.getSource = () => { throw new Error('Unavailable controller'); };
			row.find('input').trigger('change');
			window.SkyeContentSources = {getSource: () => 'builder'};
			row.find('input').trigger('change');
		});
		await page.clock.runFor(250);
		assert.deepEqual(await page.evaluate(() => window.reloads), [], 'only active builder media can trigger a reload');
		assert.deepEqual(errors, []);
	} finally {
		await page.close();
	}
};
