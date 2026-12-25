// Renders the wordpress.org directory assets from the sources next to this file into
// .wordpress-org/ (the folder bin/deploy-svn.sh copies to the plugin's SVN `assets`):
//
//   icon.svg              copied from icon.svg
//   icon-128x128.png      icon.svg at 128×128
//   icon-256x256.png      icon.svg at 256×256
//   banner-772x250.png    banner.html at 772×250
//   banner-1544x500.png   banner.html at 772×250, device scale 2
//
// Needs Playwright with Chromium: `npm install` in this repository, then
// `npx playwright install chromium` and `node tools/wporg-assets/render.mjs`.

import { chromium } from '@playwright/test';
import { copyFile, mkdir } from 'node:fs/promises';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

const SOURCE_DIR = dirname(fileURLToPath(import.meta.url));
const OUTPUT_DIR = resolve(SOURCE_DIR, '../../.wordpress-org');

async function render(browser, source, { width, height, scale, out, transparent = false }) {
    const context = await browser.newContext({ viewport: { width, height }, deviceScaleFactor: scale });
    const page = await context.newPage();

    await page.goto(pathToFileURL(join(SOURCE_DIR, source)).href);
    await page.evaluate(() => document.fonts.ready);
    await page.screenshot({ path: join(OUTPUT_DIR, out), clip: { x: 0, y: 0, width, height }, omitBackground: transparent });
    await context.close();
    console.log(`${out} (${width * scale}x${height * scale})`);
}

await mkdir(OUTPUT_DIR, { recursive: true });

const browser = await chromium.launch();

try {
    // icon.svg has a viewBox and no width/height, so opened as a document it fills the viewport.
    for (const size of [128, 256]) {
        await render(browser, 'icon.svg', { width: size, height: size, scale: 1, out: `icon-${size}x${size}.png`, transparent: true });
    }

    for (const scale of [1, 2]) {
        await render(browser, 'banner.html', { width: 772, height: 250, scale, out: `banner-${772 * scale}x${250 * scale}.png` });
    }
} finally {
    await browser.close();
}

await copyFile(join(SOURCE_DIR, 'icon.svg'), join(OUTPUT_DIR, 'icon.svg'));
console.log('icon.svg');
