/* Deterministic transfer budgets, not a Lighthouse/Core Web Vitals claim. */
const fs=require('node:fs'),path=require('node:path'),zlib=require('node:zlib'),assert=require('node:assert/strict');
const root='ahrom-sanat/assets',shared=['css/tailwind.css','css/fonts.css','css/base.css','css/components.css','css/header-footer.css','js/navigation.js'];
const contexts={home:['css/home.css'],journal:['css/archive-blog.css','css/article-cards.css','js/blog-filter.js'],article:['css/single-blog.css','css/article-cards.css','css/article-prose.css'],project:['css/single-project.css','js/single-project.js'],contact:['css/contact.css','js/contact-page.js'],service:['css/single-service.css','css/article-prose.css']};
const report={fontBytes:fs.statSync(path.join(root,'fonts/anjoman/AnjomanMaxVF.woff2')).size,contexts:{}};
assert(report.fontBytes<=210*1024,'Shared WOFF2 budget exceeded');
for(const[name,extra]of Object.entries(contexts)){
 const sizes=[...shared,...extra].map(file=>{const bytes=fs.readFileSync(path.join(root,file));return {file,raw:bytes.length,gzip:zlib.gzipSync(bytes).length};});
 const total=sizes.reduce((a,b)=>a+b.gzip,0);assert(total<=35*1024,`${name} CSS+JS gzip exceeds 35 KiB`);report.contexts[name]={gzipBytes:total,files:sizes};
}
fs.mkdirSync('test-results',{recursive:true});fs.writeFileSync('test-results/quality-assets.json',JSON.stringify(report,null,2));
console.log(JSON.stringify({fontBytes:report.fontBytes,contextGzipBytes:Object.fromEntries(Object.entries(report.contexts).map(([k,v])=>[k,v.gzipBytes]))}));
