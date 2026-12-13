/* Local font regression: real WOFF2 decoding and all typography tokens. */
const {chromium,expect}=require('@playwright/test');
const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
(async()=>{
 const browser=await chromium.launch({executablePath:process.env.HEADER_BROWSER_EXECUTABLE||undefined});
 try{
  const page=await browser.newPage();
  await page.route('https://font-test.invalid/**',route=>{
   const relative=new URL(route.request().url()).pathname.slice(1);
   const file=path.resolve('ahrom-sanat/assets',relative);
   if(!file.startsWith(path.resolve('ahrom-sanat/assets')+path.sep)||!fs.existsSync(file))return route.abort();
   return route.fulfill({path:file});
  });
  const requests=[];page.on('request',r=>requests.push(r.url()));
  await page.setContent(`<base href="https://font-test.invalid/">
   <link rel="stylesheet" href="css/tailwind.css"><link rel="stylesheet" href="css/fonts.css">
   <link rel="stylesheet" href="css/base.css"><link rel="stylesheet" href="css/components.css">
   <link rel="stylesheet" href="css/article-prose.css">
   <body dir="rtl"><h1>اهرم صنعت</h1><p>متن فارسی و English 123</p><button>ارسال</button>
   <input value="نمونه"><select><option>انتخاب</option></select><textarea>پیام</textarea>
   <span class="mono">DEMO-123</span><span class="as-kicker">TECHNICAL FILE</span>
   <div class="editor-styles-wrapper"><p>ویرایشگر</p><pre><code>const sample = 1;</code></pre></div></body>`);
  await page.evaluate(()=>document.fonts.ready);
  assert(await page.evaluate(()=>document.fonts.check('400 16px Vazirmatn','اهرم صنعت English 123')),'Vazirmatn did not decode');
  const families=await page.locator('h1,p,button,input,select,textarea,.mono,.as-kicker,pre,code').evaluateAll(elements=>elements.map(el=>getComputedStyle(el).fontFamily));
  assert(families.every(f=>f.startsWith('Vazirmatn')||f.startsWith('"Vazirmatn"')),JSON.stringify(families));
  assert(requests.some(url=>url.endsWith('Vazirmatn-Variable.woff2')),'No local font request');
  assert(!requests.some(url=>/anjoman|googleapis|gstatic/i.test(url)),'Old or remote font requested');
  for(const width of [320,390,1440]){await page.setViewportSize({width,height:900});await expect(page.locator('h1')).toBeVisible();}
  console.log('Local Vazirmatn WOFF2 decoding, text/controls/labels/editor/code families and no CDN font requests passed.');
 }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exit(1);});
