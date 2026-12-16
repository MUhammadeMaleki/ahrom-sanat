const{chromium,expect}=require('@playwright/test');
const assert=require('node:assert/strict'),fs=require('node:fs');
(async()=>{
 const browser=await chromium.launch({executablePath:process.env.HEADER_BROWSER_EXECUTABLE||undefined});
 try{
  const page=await browser.newPage({viewport:{width:1440,height:1000}}),errors=[];page.on('pageerror',error=>errors.push(error.message));
  const url=name=>`http://127.0.0.1:8080/service-template-${name}-ci.html`;
  await page.goto(url('rich'));await page.evaluate(()=>document.fonts.ready);
  await expect(page.locator('h1')).toHaveCount(1);
  await expect(page.locator('.service-tool-chip')).toHaveCount(4);
  await expect(page.locator('.service-ind-card')).toHaveCount(4);
  await expect(page.locator('.service-ind-strip')).toHaveCount(1);
  // Tailwind Preflight sets border-style: solid even when no border is painted.
  for (const side of ['top','right','bottom','left']) {
    await expect(page.locator('.service-hero-media')).toHaveCSS(`border-${side}-width`,'0px');
  }
  await expect(page.locator('.service-machine-chapter')).toHaveCount(2);
  await expect(page.locator('.service-tool-table tbody tr')).toHaveCount(2);
  await expect(page.locator('.service-pillar-box')).toHaveCount(3);
  await expect(page.locator('.service-fac-main')).toHaveCount(1);
  await expect(page.locator('.service-faq-item')).toHaveCount(2);
  await expect(page.locator('.service-cta-panel')).toHaveCount(1);
  await expect(page.locator('.service-section')).toHaveCount(3);
  await expect(page.locator('.project-card')).toHaveCount(3);
  await expect(page.locator('.service-pending')).toHaveCount(0);
  await expect(page.locator('.service-hero img')).toHaveAttribute('fetchpriority','high');
  await expect(page.locator('.service-hero img')).toHaveAttribute('srcset',/\d+w/);
  for(const width of[1440,1025,1024,768,700,390,320]){
   await page.setViewportSize({width,height:1000});
   const copy=await page.locator('.service-hero-copy').boundingBox(),media=await page.locator('.service-hero-media').boundingBox();
   if(width>1024){assert(copy.x>media.x);assert(Math.abs(copy.width/media.width-1.05/.95)<.02);}
   else assert(media.y>copy.y,'Service hero must stack');
   const visual=await page.locator('.service-hero-media .as-media-frame__visual').boundingBox();assert(Math.abs(visual.width/visual.height-1.2)<.01);
   assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),`Service overflow ${width}`);
   if([1440,390].includes(width))await page.screenshot({path:`test-results/service-template-${width}.png`,fullPage:true});
  }
  await page.locator('.service-hero .as-button--primary').focus();await expect(page.locator('.service-hero .as-button--primary')).toBeFocused();await expect(page.locator('.service-hero .as-button--primary')).not.toHaveCSS('box-shadow','none');
  await page.locator('.service-faq-item summary').nth(1).click();await expect(page.locator('.service-faq-item').nth(1)).toHaveAttribute('open','');
  for(const selector of['h1','.service-intro','.service-machine-copy h3','.service-section h2','.prj-content h3'])await page.locator(selector).first().evaluate(el=>el.textContent='LONGUNBROKENCONTENT'.repeat(35));assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
  for(const state of['empty','pending','no-acf']){await page.goto(url(state));await expect(page.locator('.service-pending')).toHaveCount(1);await expect(page.locator('.service-hero-media,.service-projects,.service-section,.service-highlights,.service-industries,.service-machinery,.service-matrix,.service-facility,.service-faq-cta')).toHaveCount(0);if(state!=='empty')await expect(page.locator('.service-native-body')).toContainText('NATIVE-SERVICE-CONTENT');}
  await page.goto(url('locked'));await expect(page.locator('.post-password-form')).toHaveCount(1);await expect(page.locator('.service-section,.service-pending,.service-hero-media,.service-projects,.service-highlights,.service-industries,.service-machinery,.service-matrix,.service-facility,.service-faq-cta')).toHaveCount(0);
  const route=JSON.parse(fs.readFileSync('test-results/service-template-route-ci.json','utf8'));assert(route.url.startsWith('http://127.0.0.1:8080/'));const response=await page.goto(route.url);assert.equal(response.status(),200);await expect(page.locator('main.single-service-page')).toHaveCount(1);await expect(page.locator('.service-machine-chapter')).toHaveCount(2);await expect(page.locator('.service-section')).toHaveCount(3);await expect(page.locator('.service-pending')).toHaveCount(0);
  const native=await browser.newContext({javaScriptEnabled:false,viewport:{width:390,height:900}}),nativePage=await native.newPage();await nativePage.goto(route.url);await expect(nativePage.locator('.service-machine-chapter')).toHaveCount(2);await expect(nativePage.locator('.service-section')).toHaveCount(3);await expect(nativePage.locator('.service-hero .as-button--primary')).toHaveAttribute('href','https://example.test/contact/');assert(await nativePage.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));await native.close();assert.deepEqual(errors,[]);
  console.log('Service template: real WP route, RTL 320–1440, 1.05/.95 hero and 6/5 image, Phase 2 Day-Petrol bands, FAQ/no-JS, long/empty/pending/locked/no-ACF states passed.');
 }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exit(1);});
