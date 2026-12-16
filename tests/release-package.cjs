const fs=require('node:fs'),assert=require('node:assert/strict'),crypto=require('node:crypto');
const {unzipSync}=require('fflate');
const version=require('../package.json').version;
const manifest=JSON.parse(fs.readFileSync(`dist/ahrom-sanat-${version}.manifest.json`,'utf8'));
const bytes=fs.readFileSync(`dist/ahrom-sanat-${version}.zip`),hash=b=>crypto.createHash('sha256').update(b).digest('hex'),files=unzipSync(bytes);
// Includes both services' optimized photo sets; raw originals remain outside the theme.
assert.equal(hash(bytes),manifest.sha256);assert(bytes.length<3*1024*1024,'Theme ZIP budget exceeded');
assert.deepEqual(Object.keys(files).sort(),manifest.files.map(f=>f.path).sort());
for(const entry of manifest.files){assert.equal(hash(files[entry.path]),entry.sha256);assert.equal(hash(fs.readFileSync(entry.path)),entry.sha256);assert(!/node_modules|(^|\/)\.env|\.git\/|assets\/tailwind\/|Anjoman Max Super|(^|\/)README\.md$/.test(entry.path));}
for(const name of ['style.css','index.php','functions.php','front-page.php','page-contact.php','single-project.php','assets/css/tailwind.css','assets/fonts/vazirmatn/Vazirmatn-Variable.woff2','assets/fonts/vazirmatn/OFL.txt'])assert(files['ahrom-sanat/'+name],`Missing ${name}`);
assert(Buffer.from(files['ahrom-sanat/style.css']).toString('utf8').includes('Version: '+version));
console.log('Installable single-root ZIP, version, file/ZIP hashes, production-only contents and font license passed.');
