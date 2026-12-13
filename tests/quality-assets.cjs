/* Deterministic transfer budgets, not a Lighthouse/Core Web Vitals claim. */
const fs=require('node:fs'),path=require('node:path'),zlib=require('node:zlib'),assert=require('node:assert/strict');
const root='ahrom-sanat/assets',shared=['css/tailwind.css','css/fonts.css','css/base.css','css/components.css','css/header-footer.css','js/navigation.js'];
const contexts={home:['css/home.css'],journal:['css/archive-blog.css','css/article-cards.css','js/blog-filter.js'],article:['css/single-blog.css','css/article-cards.css','css/article-prose.css'],project:['css/single-project.css','js/single-project.js'],contact:['css/contact.css','js/contact-page.js'],service:['css/single-service.css','css/article-prose.css']};
const report={fontBytes:fs.statSync(path.join(root,'fonts/vazirmatn/Vazirmatn-Variable.woff2')).size,contexts:{}};
// Numerical checks complement axe's "incomplete" results over SVG/photo backgrounds.
const tokens=fs.readFileSync(path.join(root,'tailwind/tokens.css'),'utf8');
const color=name=>tokens.match(new RegExp(`--color-${name}:\\s*#([0-9a-f]{6});`,'i'))[1].match(/../g).map(v=>parseInt(v,16));
const luminance=rgb=>rgb.map(v=>v/255).map(v=>v<=.04045?v/12.92:((v+.055)/1.055)**2.4).reduce((a,v,i)=>a+v*[.2126,.7152,.0722][i],0);
const ratio=(a,b)=>(Math.max(luminance(a),luminance(b))+.05)/(Math.min(luminance(a),luminance(b))+.05);
const blend=(a,b,alpha)=>a.map((v,i)=>v*alpha+b[i]*(1-alpha));
report.contrast={};
for(const[fg,bg]of [['ink','bg'],['ink-soft','bg'],['muted','bg-alt'],['on-petrol','petrol'],['on-petrol','petrol-dark']]){
 const value=ratio(color(fg),color(bg));assert(value>=4.5,`${fg}/${bg} contrast ${value}`);report.contrast[`${fg}/${bg}`]=value;
}
const patterned=blend(color('petrol'),color('bg'),.28);
report.contrast.smallPetrolOnPattern=ratio(color('petrol-dark'),patterned);
report.contrast.photoDateWorstCase=ratio(color('surface'),blend(color('ink'),[255,255,255],.8));
assert(report.contrast.smallPetrolOnPattern>=4.5);assert(report.contrast.photoDateWorstCase>=4.5);
assert(report.fontBytes<=210*1024,'Shared WOFF2 budget exceeded');
for(const[name,extra]of Object.entries(contexts)){
 const sizes=[...shared,...extra].map(file=>{const bytes=fs.readFileSync(path.join(root,file));return {file,raw:bytes.length,gzip:zlib.gzipSync(bytes).length};});
 const total=sizes.reduce((a,b)=>a+b.gzip,0);assert(total<=35*1024,`${name} CSS+JS gzip exceeds 35 KiB`);report.contexts[name]={gzipBytes:total,files:sizes};
}
fs.mkdirSync('test-results',{recursive:true});fs.writeFileSync('test-results/quality-assets.json',JSON.stringify(report,null,2));
console.log(JSON.stringify({fontBytes:report.fontBytes,contextGzipBytes:Object.fromEntries(Object.entries(report.contexts).map(([k,v])=>[k,v.gzipBytes]))}));
