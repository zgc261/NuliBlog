// CLI only: node tests/article-gallery-test.cjs
const assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path'),vm=require('node:vm');
const marked=require(path.resolve(__dirname,'../../../plugin/xiurr_editormd_plus/assets/vendor/editor.md/lib/marked@4.2.4/marked.umd.min.js'));
const ctx={window:{marked},document:{readyState:'loading',addEventListener(){}},WeakSet};
for(const name of ['article-gallery','properties'])vm.runInNewContext(fs.readFileSync(path.join(__dirname,'../js/'+name+'.js'),'utf8'),ctx);
function render(source){const renderer=ctx.window.NuliBlogGalleryRenderer(new marked.Renderer());return marked.parse(source,{renderer});}
const gallery=ctx.window.NuliBlogGallery,photo='![机器正面](/front.jpg "整机外观")\n![接口](/side.jpg "接口说明")';
for(const args of ['layout=single','layout=grid columns=2','layout=grid columns=3','layout=grid columns=4','layout=feature main=1 columns=3','layout=feature main=2 columns=4','layout=justified','layout=feature main=2 columns=3','layout=feature main=1 columns=2','layout=feature main=1 columns=2 direction=horizontal','layout=feature main=1 columns=3 direction=horizontal']){
 const result=gallery.markdown(':::gallery '+args+'\n'+photo+'\n:::');assert.match(render(result),/class="nb-article-gallery"/);assert.equal((render(result).match(/<img /g)||[]).length,2);
}
console.log('PASS all layouts preserve standard Markdown image rendering');
const block=':::gallery layout=grid columns=3\n'+photo+'\n:::';assert.equal(gallery.markdown(block).split('\n').length,block.split('\n').length);console.log('PASS valid galleries preserve source line count for the editor outline');
for(const fence of ['```','~~~~']){const source=fence+'markdown\n:::gallery layout=grid\n'+photo+'\n:::\n'+fence;assert.equal(gallery.markdown(source),source);}
assert.equal(gallery.markdown('    :::gallery layout=single\n    example'),'    :::gallery layout=single\n    example');
console.log('PASS fenced and indented code examples remain literal');
for(const bad of ['layout=unknown','columns=8','main=3','layout=grid columns=3 columns=4','title=<script>']){const result=gallery.markdown(':::gallery '+bad+'\n'+photo+'\n:::');assert.match(result,/nb-gallery-warning/);assert.doesNotMatch(result,/<div class="nb-article-gallery"/);}
assert.equal(gallery.imagesOnly('ordinary paragraph'),false);assert.equal(gallery.imagesOnly(photo),true);assert.equal(gallery.imagesOnly('![a][ref]\n\n[ref]: /a.jpg'),true);
const badBody=gallery.markdown(':::gallery layout=grid\n<script>alert(1)</script>\n:::');assert.match(marked.parse(badBody),/&lt;script&gt;/);assert.doesNotMatch(marked.parse(badBody),/<script>/);
const missing=gallery.markdown(':::gallery layout=grid\n'+photo+'\n\n## 后续正文');assert.match(missing,/缺少/);assert.match(missing,/## 后续正文/);
console.log('PASS invalid parameters, nonimage content and incomplete blocks stay visible');
const source='---\ncover_layout: left\n---\n\n:::gallery layout=feature main=1 columns=3\n'+photo+'\n:::\n\n正文';
const parsed=ctx.window.NuliBlogMarkdownBody(source);assert.match(render(parsed),/nb-article-gallery/);assert.doesNotMatch(parsed,/cover_layout/);assert.match(parsed,/正文/);assert.match(source,/cover_layout/);
console.log('PASS metadata stripping and gallery rendering share the preprocessor without mutating source');

const off=new marked.Renderer();off.html=raw=>raw.replace(/</g,'&lt;').replace(/>/g,'&gt;');const safe=ctx.window.NuliBlogGalleryRenderer(off);
assert.match(safe.html('<script>alert(1)</script>'),/&lt;script&gt;/);assert.match(safe.html('<div class="nb-article-gallery" onclick="alert(1)">'),/&lt;div/);
const output=marked.parse(gallery.markdown(':::gallery layout=grid\n'+photo+'\n:::'),{renderer:safe});assert.match(output,/alt="机器正面" title="整机外观"/);assert.match(output,/<\/div>/);
assert.match(render('```html\n<!--nb-gallery layout=grid columns=3 main=1-->\n```'),/&lt;!--nb-gallery/);
console.log('PASS raw HTML restrictions, fenced marker examples and image captions preserved');

for(const width of [250,390,650,900])for(const ratios of [[1,1.5,.75,2,1],[.1,12,1,1.2,2,.5,1],[1]]){const rows=gallery.partition(ratios,width);assert.equal(rows.reduce((a,b)=>a+b,0),ratios.length);let start=0;for(const count of rows){assert.ok(count>0&&count<=(width<480?2:4));const total=ratios.slice(start,start+count).reduce((a,b)=>a+b,0),height=(width-10*(count-1))/total;assert.ok(height>0&&Number.isFinite(height));assert.ok(Math.abs(height*total+10*(count-1)-width)<.001);start+=count;}}
console.log('PASS justified row partition fills every row, preserves all ratios and reduces mobile columns');

for(const args of ['layout=feature main=2 columns=3 direction=horizontal','layout=feature main=1 columns=4 direction=horizontal','layout=grid direction=horizontal','layout=feature direction=sideways'])assert.equal(gallery.options(args),null);
assert.match(render(gallery.markdown(':::gallery layout=feature main=1 columns=3 direction=horizontal\n'+photo+'\n:::')),/data-nb-direction="horizontal"/);
assert.match(render('<!--nb-gallery layout=feature columns=3 main=1-->\n'+photo+'\n<!--/nb-gallery-->'),/data-nb-direction="vertical"/);
console.log('PASS fixed combinations, horizontal direction validation and legacy gallery markers');

for(const width of [480,650.5,900])for(const main of [.7,1.5,2.4])for(const details of [[1.5,1.2],[.8,1.4,2]]){const geometry=gallery.sideGeometry(width,main,details);if(!geometry)continue;assert.ok(Math.abs(geometry.left+geometry.right+10-width)<.0001);assert.ok(Math.abs((geometry.left-2)/(geometry.height-2)-main)<.0001);assert.ok(Math.abs(geometry.rows.reduce((a,b)=>a+b,0)+10*(details.length-1)-geometry.height)<.0001);geometry.rows.forEach((h,i)=>assert.ok(Math.abs((geometry.right-2)/(h-2)-details[i])<.0001));}
assert.equal(gallery.sideGeometry(100,20,[.1,.1,.1]),null);
console.log('PASS horizontal geometry aligns both columns and fills every frame without cropping');
