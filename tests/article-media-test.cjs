// Run from the site root: node zb_users/theme/NuliBlog/tests/article-media-test.cjs
const assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path'),vm=require('node:vm');
const marked=require(path.resolve(__dirname,'../../../plugin/xiurr_editormd_plus/assets/vendor/editor.md/lib/marked@4.2.4/marked.umd.min.js'));
const ctx={window:{marked,addEventListener(){}},document:{readyState:'loading',addEventListener(){}},location:{href:'https://zgc261.com/test.html'},URL};
for(const name of ['properties','article-gallery','article-media'])vm.runInNewContext(fs.readFileSync(path.join(__dirname,'../js/'+name+'.js'),'utf8'),ctx);
const api=ctx.window.NuliBlogMedia;
function render(source,restrict=false){const renderer=new marked.Renderer();if(restrict)renderer.html=raw=>raw.replaceAll('<','&lt;');return marked.parse(ctx.window.NuliBlogMarkdownBody(source),{renderer:ctx.window.NuliBlogGalleryRenderer(renderer)});}
const video=':::video\nsrc: https://example.com/movie.mp4?token=a:b&v=2\nposter: /cover.jpg\ntitle: 演示视频\ncaption: 产品说明\n:::';
const audio=':::audio\nsrc: /music.mp3\ntitle: 收听记录\nartist: 张宁\n:::';
assert.match(render(video,true),/<video controls controlslist="nodownload" preload="auto"/);assert.match(render(video),/poster="https:\/\/zgc261.com\/cover.jpg"/);assert.match(render(audio),/<audio controls controlslist="nodownload" preload="auto"/);
assert.equal(api.markdown(video).split('\n').length,video.split('\n').length);
assert.doesNotMatch(render(video+ '\n\n'+audio),/autoplay/);
assert.match(render('---\nsummary: 概述\n---\n\n'+video+'\n\n:::gallery layout=grid columns=3\n![图](/a.jpg)\n:::\n\n'+audio),/nb-article-gallery/);
assert.equal((render(video+'\n\n'+audio).match(/data-nb-media/g)||[]).length,2);
for(const fence of ['```','~~~~']){const sample=fence+'markdown\n'+video+'\n'+fence;assert.equal(api.markdown(sample),sample);assert.doesNotMatch(render(sample),/<video/);}
assert.doesNotMatch(render('    '+video.replaceAll('\n','\n    ')),/<video/);
for(const bad of ['javascript:alert(1)','data:video/mp4,test','//evil.example/a.mp4','https://user:pass@example.com/a.mp4','https://example.com/" onerror="bad','https://example.com/\u0000x'])assert.doesNotMatch(render(':::video\nsrc: '+bad+'\n:::'),/<video/);
for(const body of ['title: no file','src: /one.mp4\nsrc: /two.mp4','src: /one.mp4\nunknown: test'])assert.doesNotMatch(render(':::video\n'+body+'\n:::'),/<video/);
assert.doesNotMatch(render(':::video\nsrc: /one.mp4'),/<video/);
assert.match(render(':::audio\nsrc: /a.mp3\ntitle: <img src=x onerror=alert(1)>\ncaption: "<script>"\n:::'),/&lt;img/);
assert.doesNotMatch(render(':::audio\nsrc: /a.mp3\ntitle: <img src=x onerror=alert(1)>\n:::'),/<img/);
assert.match(render('<script>alert(1)</script>',true),/&lt;script/);
assert.equal(api.render({type:'audio',src:'javascript:alert(1)'}),'');
console.log('PASS video/audio rendering, source line counts, gallery + metadata composition, literal code, invalid input and URL/HTML safety');

for(const type of ['video','audio'])for(const layout of ['list','playlist'].concat(type==='video'?['grid']:[])){
 const block=':::'+type+' layout='+layout+(layout==='grid'?' columns=3':'')+'\nsrc: /one.'+(type==='video'?'mp4':'mp3')+'\ntitle: 第一段\n---\nsrc: /two.'+(type==='video'?'mp4':'mp3')+'\ntitle: 第二段\n:::';
 const html=render(block,true);assert.match(html,new RegExp(layout==='playlist'?'nb-media-playlist':'nb-media-group-'+layout));
 assert.equal((html.match(new RegExp('<'+type+' controls','g'))||[]).length,layout==='playlist'?1:2);
 assert.equal(api.markdown(block).split('\n').length,block.split('\n').length);
 assert.doesNotMatch(render('```markdown\n'+block+'\n```'),new RegExp('<'+type+' controls'));
}
for(const options of ['layout=oops','layout=grid columns=5','layout=grid columns=2 columns=3','layout=playlist unknown=test'])assert.doesNotMatch(render(':::video '+options+'\nsrc: /a.mp4\n:::'),/<video controls/);
for(const body of ['src: /a.mp4\n---','src: /a.mp4\n---\nsrc: javascript:alert(1)'])assert.doesNotMatch(render(':::video layout=list\n'+body+'\n:::'),/<video controls/);
assert.doesNotMatch(render(':::audio layout=grid\nsrc: /a.mp3\n:::'),/<audio controls/);
assert.doesNotMatch(render(':::video\nsrc: /a.mp4\n---\nsrc: /b.mp4\n:::'),/<video controls/);
const collectionHtml=render(':::audio layout=playlist\nsrc: /a.mp3\ntitle: <script>alert(1)</script>\n---\nsrc: /b.mp3\ntitle: \" onclick=alert(1)\n:::');
assert.doesNotMatch(collectionHtml,/<script>/);assert.match(collectionHtml,/data-nb-media-track=/);
console.log('PASS all collection layouts, shared player rendering, invalid collection parameters, escaped track data and source line counts');

assert.doesNotMatch(render(video+'\n\n'+audio),/打开原文件|nb-media-footer[^]*?<a /);

for(const type of ['audio','video'])for(const preload of ['auto','metadata','none'])for(const autoplay of ['true','false']){
 const html=render(':::'+type+'\nsrc: /a.mp4\npreload: '+preload+'\nautoplay: '+autoplay+'\n:::');
 assert.match(html,new RegExp('preload="'+preload+'"'));
 assert.equal(/<\w+[^>]*\sautoplay(?:[\s>])/.test(html),autoplay==='true');
 assert.match(html,/controlslist="nodownload"/);
}
for(const bad of ['preload: invalid','autoplay: yes','autoplay: false\nautoplay: true'])assert.doesNotMatch(render(':::video\nsrc: /v.mp4\n'+bad+'\n:::'),/<video controls/);
for(const count of [1,2,3,5]){
 const html=render(':::audio layout=playlist\n'+Array.from({length:count},(_,i)=>'src: /'+i+'.mp3').join('\n---\n')+'\n:::');
 assert.equal((html.match(/ aria-pressed="false" hidden/g)||[]).length,Math.max(0,count-2));
 assert.equal(html.includes('data-nb-media-expand'),count>2);
}
console.log('PASS preload/autoplay defaults and overrides, boolean safety, download hint and two-item collapsed playlists');
