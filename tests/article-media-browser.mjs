// Run from site root: node zb_users/theme/NuliBlog/tests/article-media-browser.mjs
// Uses the installed Editor.md renderer, DOMPurify and real CodeMirror.
import fs from 'node:fs';import path from 'node:path';import os from 'node:os';import http from 'node:http';import {spawn,spawnSync} from 'node:child_process';
const work=path.join(os.tmpdir(),'nuliblog-showcase-tests'),theme=path.resolve('zb_users/theme/NuliBlog');
fs.mkdirSync(work,{recursive:true});
const managerPreview=spawnSync(process.env.PHP_BINARY||'C:/Users/79811/AppData/Local/Temp/bitiful-s4-tests/php/php.exe',['-n',path.resolve('zb_users/plugin/bitiful_s4/tests/manager-preview.php'),path.join(work,'bitiful-manager.html')],{encoding:'utf8',windowsHide:true});if(managerPreview.status!==0)throw Error(managerPreview.stderr||managerPreview.stdout||'PHP manager fixture failed');
const sleep=ms=>new Promise(r=>setTimeout(r,ms));
let uploadCalls=[],uploadFailureName='';
const server=http.createServer((req,res)=>{let pathname=new URL(req.url,'http://localhost').pathname;
 if(['/zb_system/script/c_html_js_add.php','/zb_system/script/zblogphp.js'].includes(pathname)){res.setHeader('Content-Type','text/javascript');res.end("window.zbp={plugin:{unbind:function(){},on:function(){}}};window.bloghost='/';");return;}
 if(pathname==='/test-media-upload'){
  const chunks=[];req.on('data',chunk=>chunks.push(chunk));req.on('end',()=>{const body=Buffer.concat(chunks).toString('latin1');const name=/filename="([^"]+)"/.exec(body)?.[1]||'';uploadCalls.push({name,csrf:body.includes('upload-test-token'),kind:body.includes('audio')});res.setHeader('Content-Type','application/json');if(name===uploadFailureName){res.writeHead(400);res.end(JSON.stringify({ok:false,message:'模拟上传失败'}));}else res.end(JSON.stringify({ok:true,data:{name,kind:'audio',url:base+'/never-load-'+name,size:100,id:uploadCalls.length}}));});return;
 }
 let file=(pathname.endsWith('.html')||/media-(?:photo-\d|small)\.png$/.test(pathname))?path.join(work,path.basename(pathname)):path.resolve('.'+pathname);
 if(!file.startsWith(path.resolve('.')+path.sep)&&!file.startsWith(work+path.sep)){res.writeHead(404);res.end();return;}
 if(!fs.existsSync(file)){res.writeHead(404);res.end();return;}
 res.setHeader('Content-Type',file.endsWith('.html')?'text/html; charset=utf-8':file.endsWith('.css')?'text/css':file.endsWith('.js')?'text/javascript':file.endsWith('.png')?'image/png':'application/octet-stream');res.end(fs.readFileSync(file));
});
await new Promise(r=>server.listen(0,'127.0.0.1',r));const base=`http://127.0.0.1:${server.address().port}`;
const source=`:::video
src: /never-load.mp4
preload: none
poster:
title: 产品功能演示
caption: 视频说明
:::

:::audio
src: /never-load.mp3
preload: none
title: 电台收听记录
artist: 张宁
:::`;
const lib='/zb_users/plugin/xiurr_editormd_plus/assets/vendor/editor.md/';
const scripts=['/zb_system/script/jquery-2.2.4.min.js',lib+'lib/marked@4.2.4/marked.umd.min.js',lib+'lib/dompurify@2.4.1/dist/purify.min.js',lib+'lib/codemirror@5.65.10/lib/codemirror.min.js',lib+'editormd.min.js',...['properties','article-gallery','article-media'].map(n=>'/zb_users/theme/NuliBlog/js/'+n+'.js')];
fs.writeFileSync(path.join(work,'article-media.html'),'<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="'+lib+'lib/codemirror@5.65.10/lib/codemirror.css"><link rel="stylesheet" href="/zb_users/theme/NuliBlog/style/article-media.css"><style>body{margin:0;font:14px/1.75 system-ui}.words{max-width:800px;margin:auto;padding:16px;box-sizing:border-box}.editormd-menu{display:flex;flex-wrap:wrap;padding:0;list-style:none}.CodeMirror{height:150px}</style>'+scripts.map(src=>'<script src="'+src+'"></script>').join('')+'</head><body><form id="edit"><div id="editor"><ul class="editormd-menu"></ul><textarea id="source"></textarea></div></form><main class="artshow"><div class="box"><div class="words" id="preview"></div></div></main><script>window.cm=CodeMirror.fromTextArea(document.getElementById("source"));window.ContentEditor={cm:cm,editor:[$("#editor")[0]]};window.render=function(){var p=document.getElementById("preview");p.replaceChildren();editormd.markdownToHTML("preview",{markdown:cm.getValue(),htmlFilter:"",htmlDecode:false,toc:false,tex:false,flowChart:false,mermaid:false,mindMap:false,echarts:false,sequenceDiagram:false,previewCodeHighlight:false,onload:function(){}});};cm.on("change",render);cm.setValue('+JSON.stringify(source)+');</script><script src="/zb_users/theme/NuliBlog/js/media-editor.js"></script></body></html>');
// Exercise the complete Editor.md surface as well as the lightweight rendering fixture.
fs.writeFileSync(path.join(work,'article-media-editor.html'),'<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="/zb_users/plugin/xiurr_editormd_plus/assets/css/editormd.min.css"><link rel="stylesheet" href="'+lib+'lib/codemirror@5.65.10/lib/codemirror.css"><link rel="stylesheet" href="/zb_users/theme/NuliBlog/style/gallery-editor.css"><link rel="stylesheet" href="/zb_users/theme/NuliBlog/style/article-media.css"><style>body{margin:0}#edit{padding:12px}.words{margin:0}.editormd-menu>li{display:inline-block}</style>'+scripts.map(src=>'<script src="'+src+'"></script>').join('')+'</head><body><form id="edit"><div class="words"><div id="full-editor"><textarea>初始正文</textarea></div></div></form><script>window.ContentEditor=editormd("full-editor",{width:"100%",height:600,autoFocus:false,autoLoadModules:false,path:'+JSON.stringify(lib+'lib/')+',themePath:"/zb_users/plugin/xiurr_editormd_plus/assets/css/theme/",previewTheme:"github-light",searchReplace:false,toc:false,previewCodeHighlight:false,mermaid:false,mindMap:false,echarts:false,tex:false,toolbarAutoFixed:false,onload:function(){window.fullReady=true;}});window.cm=ContentEditor.cm;</script><script src="/zb_users/theme/NuliBlog/js/gallery-editor.js"></script><script src="/zb_users/theme/NuliBlog/js/media-editor.js"></script></body></html>');
const editorFixture=path.join(work,'article-media-editor.html');
fs.writeFileSync(editorFixture,fs.readFileSync(editorFixture,'utf8').replace('<script src="/zb_users/theme/NuliBlog/js/media-editor.js">','<link rel="stylesheet" href="/zb_users/plugin/bitiful_s4/assets/editor-upload.css"><script src="/zb_users/plugin/bitiful_s4/assets/editor-upload.js" data-endpoint="/test-media-upload" data-token="upload-test-token" data-max-mb="100"></script><script src="/zb_users/theme/NuliBlog/js/media-editor.js">'));
for(const name of ['alpha.wav','beta.wav'])fs.writeFileSync(path.join(work,name),Buffer.from('RIFF'+String.fromCharCode(36,0,0,0)+'WAVEfmt '));
let mediaRequests=0;server.on('request',req=>{if(/never-load(?:-\d)?\./.test(req.url))mediaRequests++;});
const profile=fs.mkdtempSync(path.join(work,'edge-'));
const edge=spawn('C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',['--headless=new','--disable-gpu','--in-process-gpu','--no-sandbox','--disable-gpu-sandbox','--disable-extensions','--disable-background-networking','--no-first-run','--no-default-browser-check','--remote-debugging-port=0','--user-data-dir='+profile,'about:blank'],{windowsHide:true,stdio:['ignore','ignore','pipe']});
edge.stderr.on('data', d=>{if(d.toString().includes('FATAL')) console.log(d.toString().slice(0,300));});
edge.on('exit',(code)=>console.log('EDGE EXIT',code));
let ws;
const watchdog=setTimeout(()=>{console.log('TIMEOUT');edge.kill();process.exit(2);},65000);
try{
 let port;
 for(let i=0;i<120;i++){try{port=fs.readFileSync(path.join(profile,'DevToolsActivePort'),'utf8').split('\n')[0];break;}catch{}await sleep(150);}
 if(!port)throw Error('Edge debug port unavailable');
 console.log('DEBUG PORT',port);
 const targets=await (await fetch(`http://127.0.0.1:${port}/json/list`)).json();
 console.log('TARGETS',targets.length);
 ws=new WebSocket(targets.find(t=>t.type==='page').webSocketDebuggerUrl);
 await new Promise((resolve,reject)=>{ws.onopen=resolve;ws.onerror=reject;});
 let sequence=0;const pending=new Map();
 ws.onmessage=e=>{const m=JSON.parse(e.data);if(m.method==='Runtime.exceptionThrown')console.log('BROWSER ERROR',JSON.stringify(m.params.exceptionDetails));if(m.id){const p=pending.get(m.id);pending.delete(m.id);m.error?p.reject(Error(JSON.stringify(m.error))):p.resolve(m.result);}};
 const call=(method,params={})=>new Promise((resolve,reject)=>{const id=++sequence;pending.set(id,{resolve,reject});ws.send(JSON.stringify({id,method,params}));});
 const evaluate=async expression=>{const r=await call('Runtime.evaluate',{expression,returnByValue:true,awaitPromise:true});if(r.exceptionDetails)throw Error(JSON.stringify(r.exceptionDetails));return r.result.value;};
 const assert=(v,msg)=>{if(!v)throw Error(msg);console.log('PASS',msg);};
 async function navigate(query=''){
  await call('Page.navigate',{url:base+'/'+query});
  for(let i=0;i<80;i++){if(await evaluate("document.readyState==='complete' && !!document.querySelector('.words')"))break;await sleep(50);}await sleep(150);
 }

 await call('Page.enable');await call('Runtime.enable');
 await call('Emulation.setEmulatedMedia',{features:[{name:'prefers-reduced-motion',value:'reduce'}]});
 async function nav(kind,width=1440){await call('Emulation.setDeviceMetricsOverride',{width,height:1000,deviceScaleFactor:1,mobile:width<768});await call('Page.navigate',{url:base+'/page-'+kind+'.html'});for(let i=0;i<100;i++){if(await evaluate("document.readyState==='complete' && !!document.querySelector('[data-showcase]')"))break;await sleep(40);}await sleep(200);}


 async function open(file,width=1440){await call('Emulation.setDeviceMetricsOverride',{width,height:1000,deviceScaleFactor:1,mobile:width<768});await call('Page.navigate',{url:base+'/'+file+'.html'});for(let i=0;i<80;i++){if(await evaluate("document.readyState==='complete' && !!document.querySelector('[data-showcase],#nb-showcase-form,.artlist,.words')"))break;await sleep(40);}await sleep(240);}












 await open('article-media');
 assert(await evaluate("document.querySelectorAll('.nb-media').length===2&&document.querySelectorAll('[data-nb-media-insert]').length===2"),'actual Editor.md + sanitizer renders players and both editor buttons');
 assert(await evaluate("Array.from(document.querySelectorAll('audio,video')).every(p=>p.controls&&p.preload==='none'&&!p.autoplay)"),'native controls, no autoplay, no preload survive sanitizer');
 assert(mediaRequests===0,'no media file requests before playback');
 assert(await evaluate("Array.from(document.querySelectorAll('audio,video')).every(p=>p.getAttribute('controlslist')==='nodownload')"),'download hint restored after actual Editor.md sanitization');

 for(const width of [1440,768,390,320]){
  await call('Emulation.setDeviceMetricsOverride',{width,height:1000,deviceScaleFactor:1,mobile:width<768});await sleep(100);
  assert(await evaluate("document.documentElement.scrollWidth<=innerWidth&&Array.from(document.querySelectorAll('audio,video')).every(e=>e.getBoundingClientRect().right<=innerWidth)"),'no horizontal overflow '+width);
 }
 await evaluate("cm.setValue('开头\\n\\n结尾');cm.setCursor({line:2,ch:0});document.querySelector('[data-nb-media-insert=video]').click()");
 assert(await evaluate("!document.querySelector('.nb-media-menu').hidden&&cm.getValue()==='开头\\n\\n结尾'"),'opening the menu does not change content');
 await evaluate("document.querySelector('[data-nb-media-preset=single]').click()");
 assert(await evaluate("cm.getValue().startsWith('开头\\n\\n:::video')&&cm.getValue().endsWith('结尾')&&cm.getSelection()==='https://example.com/video.mp4'"),'video button inserts at cursor and selects URL');
 assert(await evaluate("document.querySelectorAll('.nb-media-video').length===1"),'inserted video is visible in live preview');
 assert(await evaluate("cm.getValue().includes('preload: auto')&&cm.getValue().includes('autoplay: false')"),'insertion template exposes editable loading and playback attributes');
 await evaluate("cm.setValue('保留选中文字');cm.setSelection({line:0,ch:0},{line:0,ch:7});document.querySelector('[data-nb-media-insert=audio]').click();document.querySelector('[data-nb-media-preset=single]').click()");
 assert(await evaluate("cm.getValue().endsWith('保留选中文字')&&document.querySelectorAll('.nb-media-audio').length===1"),'audio insertion preserves selected article text');
 for(const [type,layouts] of [['video',['single','list','grid','playlist']],['audio',['single','list','playlist']]])for(const layout of layouts){
  await evaluate(`cm.setValue('');document.querySelector('[data-nb-media-insert=${type}]').click();document.querySelector('[data-nb-media-preset=${layout}]').click()`);
  assert(await evaluate(`!!document.querySelector('${layout==='single'?'.nb-media-'+type:layout==='playlist'?'.nb-media-playlist':'.nb-media-group-'+layout}')`),'preset renders '+type+' '+layout);
  for(const width of [1440,390,320]){
   await call('Emulation.setDeviceMetricsOverride',{width,height:1000,deviceScaleFactor:1,mobile:width<768});await sleep(50);
   assert(await evaluate("document.documentElement.scrollWidth<=innerWidth&&Array.from(document.querySelectorAll('.nb-media,.nb-media-playlist,.nb-media-group')).every(e=>e.getBoundingClientRect().right<=innerWidth)"),'collection fits '+type+' '+layout+' '+width);
  }

 }
 const playlist=':::audio layout=playlist\nsrc: /never-load-1.mp3\ntitle: 第一首\n---\nsrc: /never-load-2.mp3\ntitle: 第二首\ncaption: 第二首说明\n:::';
 await evaluate('cm.setValue('+JSON.stringify(playlist)+')');
 assert(await evaluate("document.querySelectorAll('audio').length===1&&document.querySelectorAll('[data-nb-media-track]').length===2"),'playlist shares one player');
 await evaluate("window.didPlay=false;document.querySelector('audio').play=()=>{didPlay=true;return Promise.resolve()};document.querySelectorAll('[data-nb-media-track]')[1].click()");
 assert(await evaluate("didPlay&&document.querySelector('audio').src.endsWith('/never-load-2.mp3')&&document.querySelector('.nb-media-heading strong').textContent==='第二首'&&document.querySelector('.nb-media-caption').textContent==='第二首说明'&&document.querySelectorAll('[aria-pressed=true][data-nb-media-track]').length===1"),'playlist selection updates file, title, caption and active state');
 const folded=':::audio layout=playlist\nsrc: /never-load-1.mp3\npreload: none\n---\nsrc: /never-load-2.mp3\npreload: none\n---\nsrc: /never-load-3.mp3\npreload: metadata\n---\nsrc: /never-load-4.mp3\npreload: none\n:::';
 await evaluate('cm.setValue('+JSON.stringify(folded)+')');
 assert(await evaluate("document.querySelectorAll('[data-nb-media-track]:not([hidden])').length===2&&!!document.querySelector('[data-nb-media-expand]')"),'playlist initially shows only two entries');
 await evaluate("document.querySelector('[data-nb-media-expand]').click()");
 assert(await evaluate("document.querySelectorAll('[data-nb-media-track]:not([hidden])').length===4&&document.querySelector('[data-nb-media-expand]').getAttribute('aria-expanded')==='true'"),'expand reveals remaining entries');
 await evaluate("document.querySelector('audio').play=()=>Promise.resolve();document.querySelectorAll('[data-nb-media-track]')[2].click();document.querySelector('[data-nb-media-expand]').click()");
 assert(await evaluate("document.querySelectorAll('[data-nb-media-track]:not([hidden])').length===2&&document.querySelector('audio').src.endsWith('3.mp3')&&document.querySelector('audio').preload==='metadata'"),'collapse keeps selected media and applies its preload');
 await evaluate("cm.setValue(':::video\\nsrc: /never-load.mp4\\npreload: metadata\\nautoplay: true\\n:::')");
 assert(await evaluate("document.querySelector('video').autoplay&&document.querySelector('video').preload==='metadata'"),'explicit autoplay and preload survive sanitizer');
 await evaluate("cm.setValue(':::audio\\nsrc: /never-load.mp3\\n:::')");
 assert(await evaluate("document.querySelector('audio').preload==='auto'&&!document.querySelector('audio').autoplay"),'missing attributes use automatic loading without autoplay');
 await evaluate("cm.setValue("+JSON.stringify(source)+");window.pauseCount=0;document.querySelector('audio').pause=()=>{pauseCount++};document.querySelector('video').dispatchEvent(new Event('play'))");
 assert(await evaluate('pauseCount===1'),'starting a player pauses the other player');
 await evaluate("document.querySelector('video').dispatchEvent(new Event('error'))");
 assert(await evaluate("document.querySelector('.nb-media-status').textContent.includes('暂时无法播放')&&!document.querySelector('.nb-media-footer a[href]')"),'error hint remains and original-file link is absent');
 await evaluate("window.dispatchEvent(new Event('pagehide'))");
 assert(await evaluate('pauseCount===2'),'page navigation pauses playback');
 // A real mouse click followed by text entry, before using any insert button.
 await open('article-media-editor',800);await sleep(500);
 assert(await evaluate("window.fullReady&&!!document.querySelector('[data-nb-media-insert]')"),'full Editor.md initializes with gallery and media controls');
 async function clickEditorAndType(text){
  const point=await evaluate("(()=>{const r=document.querySelector('.CodeMirror-lines').getBoundingClientRect();return {x:r.x+75,y:r.y+12}})()");
  await call('Input.dispatchMouseEvent',{type:'mousePressed',button:'left',buttons:1,clickCount:1,...point});
  await call('Input.dispatchMouseEvent',{type:'mouseReleased',button:'left',buttons:0,clickCount:1,...point});
  await call('Input.insertText',{text});
 }
 await clickEditorAndType('首次直接输入');
 assert(await evaluate("cm.getValue().includes('首次直接输入')&&cm.hasFocus()"),'can type on first click without opening media controls');
 for(const width of [480,1000]){
  await call('Emulation.setDeviceMetricsOverride',{width,height:1000,deviceScaleFactor:1,mobile:false});await sleep(200);
  await clickEditorAndType('换行后输入'+width);
  assert(await evaluate(`cm.getValue().includes('换行后输入${width}')`),'typing works after toolbar reflow '+width);
 }
 await evaluate("document.querySelector('[data-nb-media-insert=audio]').click()");
 await call('Input.dispatchKeyEvent',{type:'keyDown',key:'Escape',code:'Escape'});await call('Input.dispatchKeyEvent',{type:'keyUp',key:'Escape',code:'Escape'});
 assert(await evaluate("document.querySelector('.nb-media-menu').hidden&&document.activeElement.matches('[data-nb-media-insert=audio]')"),'Escape dismisses menu and restores trigger focus');
 await clickEditorAndType('关闭菜单后输入');
 assert(await evaluate("cm.getValue().includes('关闭菜单后输入')"),'typing works after dismissing menu');
 await call('Page.setInterceptFileChooserDialog',{enabled:true});
 async function chooseUploads(layout,names){
  await evaluate(`document.querySelector('[data-nb-media-insert=audio]').click();document.querySelector('[data-nb-media-upload=${layout}]').click()`);
  const doc=await call('DOM.getDocument');const input=await call('DOM.querySelector',{nodeId:doc.root.nodeId,selector:'input[type=file]'});
  await call('DOM.setFileInputFiles',{nodeId:input.nodeId,files:names.map(name=>path.join(work,name))});
 }
 await evaluate("cm.setValue('开始\\n\\n结尾');cm.setCursor({line:2,ch:0})");
 await chooseUploads('playlist',['alpha.wav','beta.wav']);
 for(let i=0;i<80;i++){if(await evaluate("cm.getValue().includes('beta.wav')"))break;await sleep(50);}
 await sleep(450);
 assert(uploadCalls.length===2&&uploadCalls.every(item=>item.csrf&&item.kind),'real multipart XHR sends scoped token and media kind for each file');
 assert(await evaluate("cm.getValue().includes(':::audio layout=playlist')&&cm.getValue().includes('alpha.wav')&&cm.getValue().includes('beta.wav')&&cm.getValue().endsWith('结尾')&&document.querySelectorAll('.editormd-preview-container audio').length===1"),'multiple upload results insert one playlist at original cursor');
 uploadFailureName='beta.wav';await evaluate("cm.setValue('保留正文');cm.setCursor({line:0,ch:0})");
 await chooseUploads('list',['alpha.wav','beta.wav']);
 for(let i=0;i<80;i++){if(await evaluate("!!document.querySelector('.bitiful-upload-dialog button:not(:disabled)')"))break;await sleep(50);}
 assert(await evaluate("document.querySelector('.bitiful-upload-dialog').textContent.includes('已完成 1 个')"),'partial failure stops queue and reports successful count');
 await evaluate("document.querySelector('.bitiful-upload-dialog button').click()");await sleep(100);
 assert(await evaluate("cm.getValue().includes('alpha.wav')&&!cm.getValue().includes('beta.wav')&&cm.getValue().endsWith('保留正文')"),'partial upload keeps successful file and preserves article text');
 assert(await evaluate("!document.querySelector('.editormd-preview-container .nb-media-footer a')"),'uploaded players also omit original-file action');
 await evaluate('ContentEditor.config({htmlDecode:true});window.cm=ContentEditor.cm;cm.setValue('+JSON.stringify('<iframe class="nb-media-embed-video" src="'+base+'/empty-embed" title="第三方视频示例" allowfullscreen></iframe>')+')');await sleep(450);
 assert(await evaluate("!!document.querySelector('.editormd-preview-container iframe.nb-media-embed-video')"),'per-article HTML decode permits embedded iframe through existing sanitizer');
 for(const width of [1440,390]){
  await call('Emulation.setDeviceMetricsOverride',{width,height:1000,deviceScaleFactor:1,mobile:false});await sleep(180);
  assert(await evaluate("(()=>{const r=document.querySelector('.editormd-preview-container iframe').getBoundingClientRect();return r.width>0&&r.right<=innerWidth&&Math.abs(r.width/r.height-16/9)<.03})()"),'embed keeps responsive 16:9 '+width);
 }
 // Official snippets without theme classes, including inline fixed dimensions.
 await call('Network.enable');await call('Network.setBlockedURLs',{urls:['*://player.bilibili.com/*']});
 await evaluate('cm.setValue('+JSON.stringify('<iframe src="https://player.bilibili.com/player.html?bvid=test" width="300" height="150" style="width:300px;height:150px" title="官方视频代码"></iframe><iframe class="nb-media-embed-audio" src="'+base+'/empty-audio" width="330" height="86" title="音乐"></iframe>')+')');await sleep(450);
 for(const width of [1440,390]){
  await call('Emulation.setDeviceMetricsOverride',{width,height:1000,deviceScaleFactor:1,mobile:false});await sleep(180);
  assert(await evaluate("(()=>{const frame=document.querySelector('.editormd-preview-container iframe'),r=frame.getBoundingClientRect(),parent=frame.parentElement,style=getComputedStyle(parent),available=parent.clientWidth-parseFloat(style.paddingLeft)-parseFloat(style.paddingRight);return Math.abs(r.width-available)<2&&Math.abs(r.width/r.height-16/9)<.03&&getComputedStyle(document.querySelector('.nb-media-embed-audio')).height==='86px'})()"),'unclassed official embed fills column, ignores fixed size and preserves audio height '+width);
 }
 await open('bitiful-manager',1440);
 assert(await evaluate("document.querySelectorAll('.media-card').length===8&&document.querySelectorAll('select[name=kind] option').length===4&&document.querySelectorAll('video').length===3&&document.querySelectorAll('audio').length===3"),'manager renders mixed media, type filter and native previews');
 assert(await evaluate("getComputedStyle(document.querySelector('.media-grid')).gridTemplateColumns.split(' ').length===6"),'manager preserves six desktop columns');
 for(const width of [1440,1024,390,320]){
  await call('Emulation.setDeviceMetricsOverride',{width,height:1000,deviceScaleFactor:1,mobile:width<768});await sleep(100);
  assert(await evaluate("document.documentElement.scrollWidth<=innerWidth"),'manager fits '+width);
 }
 console.log('ALL ARTICLE MEDIA BROWSER CHECKS PASSED');
}finally{clearTimeout(watchdog);if(ws)ws.close();edge.kill();server.close();}
