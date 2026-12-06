/* Integrated QA. Fixtures are served by the disposable WordPress CI server. */
const {chromium, firefox, webkit, expect} = require('@playwright/test');
const AxeBuilder = require('@axe-core/playwright').default;
const assert = require('node:assert/strict');
const fs = require('node:fs');
const live = process.env.QUALITY_LIVE === '1';
const fixtures = ['home-ci.html', 'home-empty-ci.html', 'journal-cards-ci.html', 'journal-cards-no-match-ci.html', 'article-body-rich-ci.html', 'article-body-empty-ci.html', 'project-results-rich-ci.html', 'project-results-empty-ci.html', 'contact-details-rich-ci.html', 'contact-details-empty-ci.html', 'service-template-rich-ci.html', 'service-template-empty-ci.html'];
const isolatedSections = ['about-ci.html','departments-ci.html','projects-ci.html','closing-ci.html'];
fixtures.push(...isolatedSections, 'project-intro-rich-ci.html','project-narrative-rich-ci.html','contact-hero-rich-ci.html','article-closing-rich-ci.html');
const urls = live ? ['/', '/?page_id=21', '/?p=1', '/?page_id=12'].map(p => 'https://muhammademaleki.ir' + p) : fixtures.map(p => 'http://127.0.0.1:8080/' + p);
(async () => {
 fs.mkdirSync('test-results', {recursive:true});
 const report = {mode: live ? 'production-read-only' : 'disposable-wordpress', checks:[]};
 let failed = false;
 for (const name of (process.env.QUALITY_ENGINES || 'chromium').split(',')) {
  const browser = await ({chromium, firefox, webkit}[name]).launch({executablePath: name === 'chromium' ? process.env.HEADER_BROWSER_EXECUTABLE || undefined : undefined});
  try {
   const context = await browser.newContext({viewport:{width:1440,height:1000}});
   const page = await context.newPage();
   const errors = []; page.on('pageerror', e => errors.push(e.message));
   for (const url of urls) {
    const response = await page.goto(url, {waitUntil:'networkidle'}); assert.equal(response.status(),200);
    await page.evaluate(() => document.fonts.ready);
    await expect(page.locator('main')).toHaveCount(1); await expect(page.locator('h1')).toHaveCount(isolatedSections.some(f => url.endsWith('/'+f)) ? 0 : 1);
    assert.equal(await page.locator('html').getAttribute('dir'), 'rtl');
    await expect(page.locator('link[rel=preload][as=font]')).toHaveCount(1);
    await expect(page.locator('link[rel=preload][as=font]')).toHaveAttribute('crossorigin','');
    const invalidImages = await page.locator('img[src*="/uploads/"]').evaluateAll(images => images.filter(img => !Number(img.getAttribute('width')) || !Number(img.getAttribute('height')) || !img.hasAttribute('alt')).map(img => img.getAttribute('src')));
    assert.deepEqual(invalidImages,[], 'Native upload images need dimensions and alt attributes');
    const check = {engine:name,url,widths:[],axeScanned:name === 'chromium',violations:[],incomplete:[]}; report.checks.push(check);
    for (const width of [1440,1024,768,390,320]) {
     await page.setViewportSize({width,height:1000});
     assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), `${name} overflow ${url} ${width}`);
     check.widths.push(width);
     if (name === 'chromium' && [1440,390].includes(width)) {
      const scan = await new AxeBuilder({page}).withTags(['wcag2a','wcag2aa','wcag21a','wcag21aa']).analyze();
      check.violations.push(...scan.violations.map(v => ({width,id:v.id,impact:v.impact,nodes:v.nodes.map(n => ({target:n.target,summary:n.failureSummary}))})));
      check.incomplete.push(...scan.incomplete.map(v => ({width,id:v.id,targets:v.nodes.map(n => n.target)})));
      if (scan.violations.length) failed = true;
     }
    }
    // The global skip link must be the first native keyboard destination.
    await page.goto(url); await page.keyboard.press('Tab');
    assert.equal(await page.evaluate(() => document.activeElement.getAttribute('href')), '#main-content');
    await page.keyboard.press('Enter'); await expect(page.locator('#main-content')).toBeFocused();
    const menu = page.locator('.header-menu-toggle');
    await menu.focus(); await page.keyboard.press('Enter');
    await expect(menu).toHaveAttribute('aria-expanded','true');
    await expect(page.locator('#header-navigation')).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(menu).toBeFocused(); await expect(menu).toHaveAttribute('aria-expanded','false');
    console.log(`${name}: ${url} — responsive/RTL/skip link/mobile menu; ${check.axeScanned ? 'axe violations='+check.violations.length : 'axe not run in this engine'}`);
   }
   assert.deepEqual(errors,[]);
  } finally { await browser.close(); }
 }
 fs.writeFileSync(`test-results/quality-${live ? 'live' : 'ci'}.json`, JSON.stringify(report,null,2));
 assert(!failed, 'Accessibility violations: inspect test-results/quality-*.json');
})().catch(e => {console.error(e);process.exit(1);});
