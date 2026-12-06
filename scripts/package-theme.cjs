/* Build an installable theme from tracked production files, never local uploads/secrets. */
const fs=require('node:fs'),path=require('node:path'),crypto=require('node:crypto'),cp=require('node:child_process');
const {zipSync}=require('fflate');
const root=path.resolve(__dirname,'..');
const git=args=>cp.execFileSync('git',['-c',`safe.directory=${root.replaceAll('\\','/')}`,...args],{cwd:root,encoding:'utf8'}).trim();
const version=fs.readFileSync(path.join(root,'ahrom-sanat/style.css'),'utf8').match(/^Version:\s*([\d.]+)\s*$/m)?.[1];
if(!/^\d+\.\d+\.\d+$/.test(version||''))throw Error('Missing semantic theme version');
const entries={},files=[];
for(const name of git(['ls-files','-z','--','ahrom-sanat']).split('\0').filter(Boolean).sort()){
 if(!name.startsWith('ahrom-sanat/')||name.includes('/../')||name.includes('\\'))throw Error('Unsafe tracked theme path');
 const relative=name.slice('ahrom-sanat/'.length);
 if(relative.startsWith('assets/tailwind/')||['README.md','.gitkeep'].includes(path.posix.basename(relative)))continue;
 if(/(^|\/)(?:\.env[^/]*|node_modules|\.git|uploads)(\/|$)/.test(relative))throw Error('Development/private file in theme');
 const file=path.join(root,name),stat=fs.lstatSync(file);
 if(!stat.isFile()||stat.isSymbolicLink())throw Error('Only regular theme files may be packaged');
 const data=fs.readFileSync(file);
 // Preserve build mtimes: runtime CSS/JS cache versions use filemtime().
 entries[name]=[data,{mtime:stat.mtime}];
 files.push({path:name,bytes:data.length,sha256:crypto.createHash('sha256').update(data).digest('hex')});
}
if(!files.some(f=>f.path==='ahrom-sanat/assets/css/tailwind.css'))throw Error('Build CSS before packaging');
const out=path.join(root,'dist');fs.mkdirSync(out,{recursive:true});
const basename=`ahrom-sanat-${version}`,zip=Buffer.from(zipSync(entries,{level:9})),sha256=crypto.createHash('sha256').update(zip).digest('hex');
fs.writeFileSync(path.join(out,basename+'.zip'),zip);
fs.writeFileSync(path.join(out,basename+'.sha256'),`${sha256}  ${basename}.zip\n`);
fs.writeFileSync(path.join(out,basename+'.manifest.json'),JSON.stringify({version,commit:git(['rev-parse','HEAD']),builtAt:new Date().toISOString(),zipBytes:zip.length,sha256,files},null,2)+'\n');
console.log(`Packaged ${files.length} tracked production files: dist/${basename}.zip (${zip.length} bytes)`);
