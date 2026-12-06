const { chromium, expect } = require('@playwright/test');
const assert = require('node:assert/strict');
(async () => {
  const browser = await chromium.launch({executablePath:process.env.HEADER_BROWSER_EXECUTABLE || undefined});
  try {
    const page = await browser.newPage({viewport:{width:1440,height:1000}}), errors=[];
    page.on('pageerror', e=>errors.push(e.message));
    const url=name=>`http://127.0.0.1:8080/project-narrative-${name}-ci.html`;
    await page.goto(url('rich')); await page.evaluate(()=>document.fonts.ready);
    const zone=page.locator('[data-project-narrative]'), aside=page.locator('.sticky-timeline-aside'), steps=page.locator('.decor-step');
    await expect(page.locator('.io-rich-box')).toHaveCount(2); await expect(steps).toHaveCount(4); await expect(aside).toHaveAccessibleName('روند استاندارد اجرا در مجموعه');
    await expect(page.locator('.decor-tl-track')).toHaveRole('list'); assert.equal(await steps.locator('a,button,[tabindex]').count(),0,'Informational workflow must not create fake controls');
    const ids=await page.locator('[id]').evaluateAll(els=>els.map(el=>el.id)); assert.equal(new Set(ids).size,ids.length,'Unique narrative IDs');
    const at=async fraction=>{await zone.evaluate((el,f)=>scrollTo(0,el.getBoundingClientRect().top+scrollY+el.offsetHeight*f-innerHeight*.5),fraction);};
    for (const [fraction,index] of [[.1,0],[.35,1],[.6,2],[.88,3],[.1,0]]) {
      await at(fraction); await expect(steps.nth(index)).toHaveClass(/is-current/); await expect(page.locator('.decor-step.is-current')).toHaveCount(1); await expect(page.locator('.decor-step.is-passed')).toHaveCount(index+1);
      await expect(page.locator('.io-rich-box').nth(fraction>=.48?1:0)).toHaveClass(/is-in-view/);
      await expect.poll(async()=>Math.abs(await page.locator('.decor-tl-track').evaluate(el=>Number(el.style.getPropertyValue('--timeline-progress')))-fraction*.9),{message:'Reading fill tracks scroll'}).toBeLessThan(.02);
    }
    await at(.4); const sticky=await aside.boundingBox(); assert.ok(Math.abs(sticky.y-104)<2,`Sticky reference top: ${sticky.y}`);
    // Native keyboard scrolling updates reading state and never steals focus.
    await page.locator('.io-prose-body a').focus(); await page.keyboard.press('PageDown'); await expect(page.locator('.io-prose-body a')).toBeFocused();
    await page.keyboard.press('Enter'); await expect(page.locator('#project-output-test')).toBeInViewport();
    for(const width of [1440,1025,1024,768,701,700,390,320]) {
      await page.setViewportSize({width,height:1000}); await page.evaluate(()=>scrollTo(0,0));
      if(width>1024){await expect(aside).toBeVisible(); const geometry=await zone.locator(':scope > *').evaluateAll(els=>els.map(el=>{const r=el.getBoundingClientRect();return{x:r.x,y:r.y,width:r.width};}));assert.ok(geometry[0].x>geometry[1].x && Math.abs(geometry[0].width/geometry[1].width-1.32/.68)<.01,'Reference RTL narrative ratio');}
      else await expect(aside).toBeHidden();
      assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),`Narrative overflow ${width}`);
      if([1440,390].includes(width)){
        // Full-page captures must start at the top or sticky/fixed elements are
        // painted at the previous scroll offset inside the stitched screenshot.
        await page.evaluate(()=>{document.activeElement?.blur();scrollTo(0,0);});
        await page.evaluate(()=>new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve))));
        await page.screenshot({path:`test-results/project-narrative-${width}.png`,fullPage:true});
      }
    }
    await page.setViewportSize({width:1440,height:450}); await expect(aside).toHaveCSS('position','static');
    await page.setViewportSize({width:1440,height:1000});
    await page.evaluate(()=>{document.querySelector('.site-header').style.minHeight='130px';}); await at(.4); await expect.poll(()=>aside.evaluate(el=>Math.round(el.getBoundingClientRect().top))).toBe(158);
    await page.emulateMedia({reducedMotion:'reduce'});for(const selector of ['.io-rich-box','.decor-step','.decor-step-dot'])await expect(page.locator(selector).first()).toHaveCSS('transition-duration','0s');
    for(const selector of ['.project-sec-heading','.io-prose-body p','.io-box-tag','.decor-step-title','td'])await page.locator(selector).first().evaluate(el=>el.textContent='LONGUNBROKENCONTENT'.repeat(35));
    await page.setViewportSize({width:320,height:900});assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'Long rich text overflow');
    for(const name of ['empty','no-acf','locked']){await page.goto(url(name));await expect(zone).toHaveCount(0);}await expect(page.locator('.post-password-form')).toBeVisible();
    for(const name of ['input','output']){await page.goto(url(name));await expect(page.locator('.io-rich-box')).toHaveCount(1);await expect(page.locator(`.${name}-box`)).toHaveCount(1);}
    const plain=await browser.newPage({javaScriptEnabled:false,viewport:{width:1440,height:1000}});await plain.goto(url('rich'));await expect(plain.locator('.io-rich-box')).toHaveCount(2);await expect(plain.locator('.decor-step')).toHaveCount(4);await expect(plain.locator('.decor-step.is-current')).toHaveCount(0);await plain.locator('.io-prose-body a').click();await expect(plain.locator('#project-output-test')).toBeInViewport();
    const route=await(await page.request.get('http://127.0.0.1:8080/project-narrative-route-ci.json')).json();const response=await page.goto(route.url);assert.equal(response.status(),200);await expect(zone).toHaveCount(1);await expect(page.locator('.io-rich-box')).toHaveCount(2);await expect(page.locator('.project-native-content')).toContainText('NATIVE-EDITOR-CONTENT');
    assert.deepEqual(errors,[]);console.log('Project narrative: real WordPress route, reference 1.32/.68 RTL geometry, 320–1440/mobile hiding, sticky/header offset and short-height fallback, forward/back scroll and native keyboard/no-JS, rich/long content/reduced motion, optional/locked/no-ACF states passed.');
  }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exit(1);});
