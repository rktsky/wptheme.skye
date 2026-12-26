/** Verify the published palette against the browser's effective root colors. */
'use strict';
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const root = path.resolve(__dirname, '..');

// Let the browser resolve shortened hex values and named colors in the delivered CSS.
const {branding} = JSON.parse(fs.readFileSync(path.join(root, 'assets/manifest.json'), 'utf8'));
const palette = JSON.parse(fs.readFileSync(path.join(root, 'dist/assets.json'), 'utf8'))._branding.colors;

/** Compare the visible root palette with the colors consumed by login and administration. */
module.exports = async function checkPageColors(page, width) {
	const actual = await page.evaluate(mapping => {
		const root = getComputedStyle(document.documentElement);
		const context = document.createElement('canvas').getContext('2d');
		return Object.fromEntries(Object.entries(mapping).map(([role, token]) => {
			const value = root.getPropertyValue(token).trim();
			if (!CSS.supports('color', value)) throw new Error('Missing or invalid color ' + token);
			context.fillStyle = value;
			return [role, context.fillStyle];
		}));
	}, branding.colors);
	assert.deepEqual(actual, palette, 'Frontend and backend palette at ' + width + ' CSS pixels');
};
