/* Native contact details on static states plus a real WordPress HTTP route. */
const {chromium,expect}=require('@playwright/test');
const assert=require('node:assert/strict'),fs=require('node:fs');
(async()=>{
  const browser=await chromium.launch({executablePath:process.env.HEADER_BROWSER_EXECUTABLE||undefined});
  try{
    const page=await browser.newPage({viewport:{width:1440,height:1000}}),errors=[];page.on('pageerror',e=>errors.push(e.message));
    const url=name=>`http://127.0.0.1:8080/contact-details-${name}-ci.html`;
    let mapRequests=0;
    await page.route('https://www.google.com/maps/embed?**',route=>{mapRequests++;return route.fulfill({contentType:'text/html',body:'<!doctype html><html lang="en"><title>CI-only embedded map</title><body>Mocked provider, no real pin</body></html>'});});
    await page.goto(url('rich'));await page.evaluate(()=>document.fonts.ready);
    await expect(page.locator('.logo-tile')).toHaveCount(8);await expect(page.locator('.faq-item')).toHaveCount(3);await expect(page.locator('.side-photo-card')).toHaveCount(2);
    assert.equal(mapRequests,0);await expect(page.locator('iframe')).toHaveCount(0);
    await expect(page.locator('.logo-tile img').first()).toHaveAttribute('alt','');await expect(page.locator('.logo-tile img').first()).toHaveAttribute('loading','lazy');
    await expect(page.locator('.side-photo-card img').first()).toHaveAttribute('srcset',/\d+w/);
    const ids=await page.locator('[id]').evaluateAll(els=>els.map(el=>el.id));assert.equal(ids.length,new Set(ids).size);
    for(const width of[1440,1025,1024,768,481,480,390,320]){
      await page.setViewportSize({width,height:1000});
      const rects=await page.locator('.logo-tile').evaluateAll(els=>els.map(el=>el.getBoundingClientRect().toJSON()));
      assert.equal(new Set(rects.map(r=>Math.round(r.x))).size,width>1024?4:width>480?2:1,`Partner grid ${width}`);
      const map=await page.locator('.map-frame-box').boundingBox(),photos=await page.locator('.facility-side-stack').boundingBox(),intro=await page.locator('.faq-intro').boundingBox(),list=await page.locator('.faq-list').boundingBox();
      if(width>1024){assert(map.x>photos.x,'RTL office/photos order');assert(Math.abs(map.width/photos.width-1.25/.75)<.02);assert(intro.x>list.x,'RTL FAQ intro');assert(Math.abs(intro.width/list.width-.78/1.22)<.02);}
      else{assert(photos.y>map.y,'Stacked workshop');assert(list.y>intro.y,'Stacked FAQ');}
      assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),`Details overflow ${width}`);
      if([1440,390].includes(width))await page.screenshot({path:`test-results/contact-details-${width}.png`,fullPage:true});
    }
    const questions=page.locator('.faq-question');await questions.nth(1).focus();await page.keyboard.press('Enter');await expect(page.locator('.faq-item[open]')).toHaveCount(1);await expect(page.locator('.faq-item').nth(1)).toHaveAttribute('open','');
    await page.keyboard.press('Space');await expect(page.locator('.faq-item[open]')).toHaveCount(0);
    await questions.nth(2).focus();await page.keyboard.press('Enter');await expect(page.locator('.faq-item').nth(2)).toHaveAttribute('open','');await expect(questions.nth(2)).toHaveCSS('outline-style','solid');
    await page.locator('[data-map-load]').click();await expect(page.locator('iframe')).toHaveCount(1);await expect.poll(()=>mapRequests).toBe(1);
    await expect(page.locator('iframe')).toHaveAttribute('title','نقشه نشانی دفتر مرکزی');await expect(page.locator('iframe')).toHaveAttribute('sandbox','allow-scripts allow-same-origin allow-popups allow-forms');await expect(page.locator('iframe')).toHaveAttribute('referrerpolicy','strict-origin-when-cross-origin');
    await expect(page.locator('.map-external-link a')).toBeVisible();await expect(page.locator('.map-top-bar a')).toHaveAttribute('rel',/noopener/);
    for(const selector of['.partner-name-box strong','.partner-name-box span','.faq-question > span:first-child','.faq-answer','.office-address','.side-photo-label'])await page.locator(selector).first().evaluate(el=>el.textContent='LONGUNBROKENCONTENT'.repeat(40));
    assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'Long details overflow');
    await page.emulateMedia({reducedMotion:'reduce'});await expect(page.locator('.logo-tile').first()).toHaveCSS('transition-duration','0s');await expect(page.locator('.faq-icon').first()).toHaveCSS('transition-duration','0s');
    await page.goto(url('partial'));await expect(page.locator('.logo-tile')).toHaveCount(1);await expect(page.locator('.logo-tile img')).toHaveCount(0);await expect(page.locator('.side-photo-card')).toHaveCount(1);await expect(page.locator('.faq-item')).toHaveCount(1);await expect(page.locator('[data-contact-map]')).toHaveCount(0);
    for(const state of['empty','no-acf','unsafe']){await page.goto(url(state));await expect(page.locator('[data-contact-map]')).toHaveCount(0);await expect(page.locator('.side-photo-card')).toHaveCount(0);if(state!=='unsafe'){await expect(page.locator('#partners,#faq')).toHaveCount(0);}await expect(page.locator('.map-frame-box.is-address-only')).toHaveCount(1);}
    await page.goto(url('locked'));await expect(page.locator('#partners,#faq,.location-gallery-section')).toHaveCount(0);
    const route=JSON.parse(fs.readFileSync('test-results/contact-details-route-ci.json','utf8'));assert(route.url.startsWith('http://127.0.0.1:8080/'));
    const response=await page.goto(route.url);assert.equal(response.status(),200);await expect(page.locator('.logo-tile')).toHaveCount(8);await expect(page.locator('.faq-item')).toHaveCount(3);await expect(page.locator('.side-photo-card')).toHaveCount(2);await expect(page.locator('iframe')).toHaveCount(0);
    await page.locator('.faq-question').nth(1).click();await expect(page.locator('.faq-item[open]')).toHaveCount(1);
    const native=await browser.newContext({javaScriptEnabled:false,viewport:{width:390,height:900}}),nativePage=await native.newPage();await nativePage.goto(route.url);await expect(nativePage.locator('.faq-item[open]')).toHaveCount(1);await nativePage.locator('.faq-question').nth(1).focus();await nativePage.keyboard.press('Enter');await expect(nativePage.locator('.faq-item').nth(1)).toHaveAttribute('open','');
    await expect(nativePage.locator('[data-map-load]')).toBeHidden();await expect(nativePage.locator('.map-external-link a')).toBeVisible();await expect(nativePage.locator('iframe')).toHaveCount(0);assert(await nativePage.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));await native.close();
    assert.deepEqual(errors,[]);console.log('Contact details: real WP route, 8/3/2 contract, RTL 320–1440 reference ratios, native keyboard/no-JS FAQ, click-only sandbox map with mocked provider, media, long/partial/empty/locked/no-ACF and reduced-motion checks passed.');
  }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exit(1);});
