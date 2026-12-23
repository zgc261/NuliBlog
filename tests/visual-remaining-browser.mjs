// Run from the site root after visual-samples.php; requires Node 22+ and Microsoft Edge.
import fs from 'node:fs';import path from 'node:path';import os from 'node:os';import http from 'node:http';import {spawn} from 'node:child_process';
const work=path.join(os.tmpdir(),'nuliblog-showcase-tests'),theme=path.resolve('zb_users/theme/NuliBlog');
const sleep=ms=>new Promise(r=>setTimeout(r,ms));
const server=http.createServer((req,res)=>{let pathname=new URL(req.url,'http://localhost').pathname;
 if(['/zb_system/script/c_html_js_add.php','/zb_system/script/zblogphp.js'].includes(pathname)){res.setHeader('Content-Type','text/javascript');res.end("window.zbp={plugin:{unbind:function(){},on:function(){}}};window.bloghost='/';");return;}
 let file=(pathname.endsWith('.html')||/media-(?:photo-\d|small)\.png$/.test(pathname))?path.join(work,path.basename(pathname)):path.resolve('.'+pathname);
 if(!file.startsWith(path.resolve('.')+path.sep)&&!file.startsWith(work+path.sep)){res.writeHead(404);res.end();return;}
 if(!fs.existsSync(file)){res.writeHead(404);res.end();return;}
 res.setHeader('Content-Type',file.endsWith('.html')?'text/html; charset=utf-8':file.endsWith('.css')?'text/css':file.endsWith('.js')?'text/javascript':file.endsWith('.png')?'image/png':'application/octet-stream');res.end(fs.readFileSync(file));
});
await new Promise(r=>server.listen(0,'127.0.0.1',r));const base=`http://127.0.0.1:${server.address().port}`;
const profile=fs.mkdtempSync(path.join(work,'edge-'));
const edge=spawn('C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',['--headless=new','--disable-gpu','--in-process-gpu','--no-sandbox','--disable-gpu-sandbox','--disable-extensions','--disable-background-networking','--no-first-run','--no-default-browser-check','--remote-debugging-port=0','--user-data-dir='+profile,'about:blank'],{windowsHide:true,stdio:['ignore','ignore','pipe']});
edge.stderr.on('data', d=>{if(d.toString().includes('FATAL')) console.log(d.toString().slice(0,300));});
edge.on('exit',(code)=>console.log('EDGE EXIT',code));
let ws;
const watchdog=setTimeout(()=>{console.log('TIMEOUT');edge.kill();process.exit(2);},120000);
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
 ws.onmessage=e=>{const m=JSON.parse(e.data);if(m.id){const p=pending.get(m.id);pending.delete(m.id);m.error?p.reject(Error(JSON.stringify(m.error))):p.resolve(m.result);}};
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


 async function open(file,width=1440){await call('Emulation.setDeviceMetricsOverride',{width,height:1000,deviceScaleFactor:1,mobile:width<768});await call('Page.navigate',{url:base+'/'+file+'.html'});for(let i=0;i<80;i++){if(await evaluate("document.readyState==='complete' && !!document.documentElement.dataset.nbVisual"))break;await sleep(40);}await sleep(240);}











 const kinds=['links','projects','products','about','archive','categories','tags','guestbook','moments','resources','reading','photography','gallery','now','changelog','series','series-article','project','moment','plain','legacy-project','404','listing-category','listing-tag','listing-search'];
 const screenshots=['projects','reading','resources','series-article','moments','about','404'];
 await call('Network.enable');await call('Network.setBlockedURLs',{urls:['*://bdimg.share.baidu.com/*']});
 for(const width of [1440,1100,768,390,320])for(const kind of kinds){
  await open('remaining-'+kind,width);await evaluate('document.fonts.ready.then(()=>true)');
  const m=await evaluate(`(()=>{let e=document.documentElement,h=document.querySelector('h1');return {width:innerWidth,scroll:e.scrollWidth,scope:e.dataset.nbVisual,title:h?.textContent}})()`);
  assert(m.scope&&m.scroll<=m.width+1,kind+' '+width+' scoped / no overflow '+JSON.stringify(m));
  if(width===1440||width===390)if(screenshots.includes(kind)){
   if(width===390)await evaluate("(()=>{let b=document.querySelector('.article-toc-toggle');if(b&&b.getAttribute('aria-expanded')==='true')b.click()})()");await sleep(100);
   const shot=await call('Page.captureScreenshot',{format:'png'});fs.writeFileSync(path.join(work,'remaining-'+kind+'-'+width+'.png'),Buffer.from(shot.data,'base64'));
  }
 }
 await open('remaining-projects');
 await evaluate("document.querySelector('button[data-view-mode=\"3\"]').click()");
 assert(await evaluate("getComputedStyle(document.querySelector('.showcase-featured .showcase-projects-grid')).gridTemplateColumns.split(' ').length===1&&getComputedStyle(document.querySelector('.showcase-group:not(.showcase-featured) .showcase-projects-grid')).gridTemplateColumns.split(' ').length===3"),'featured projects remain a list while other projects switch to three columns');
 await open('remaining-reading');
 for(const mode of ['cover-large','cover-small','detail']){
  await evaluate(`document.querySelector('button[data-view-mode="${mode}"]').click()`);
  assert(await evaluate(`document.querySelector('[data-showcase=reading]').dataset.viewMode==='${mode}'&&document.documentElement.scrollWidth<=innerWidth+1`),'reading view '+mode);
 }
 await evaluate("let r=document.querySelector('[data-rating-filter]');r.value='4';r.dispatchEvent(new Event('change'))");
 assert(await evaluate("Array.from(document.querySelectorAll('[data-showcase-card]:not([hidden])')).every(c=>c.dataset.rating==='4')&&document.querySelectorAll('[data-showcase-card]:not([hidden])').length>0"),'star filtering remains functional');
 await evaluate("let s=document.querySelector('[data-showcase-search]');s.value='不存在';s.dispatchEvent(new Event('input'))");
 assert(await evaluate("!document.querySelector('[data-filter-empty]').hidden"),'search and empty state remain functional');
 await open('remaining-resources');for(const mode of ['2','3','4']){
  await evaluate(`document.querySelector('button[data-view-mode="${mode}"]').click()`);
  assert(await evaluate(`getComputedStyle(document.querySelector('.extra-resources')).gridTemplateColumns.split(' ').length===${mode}`),'resource columns '+mode);
 }
 await open('remaining-products');await evaluate("document.querySelector('button[data-view-mode=\"3\"]').click()");
 assert(await evaluate("getComputedStyle(document.querySelector('.products-featured .products-grid')).gridTemplateColumns.split(' ').length===1"),'featured products retain list layout');
 await open('remaining-series-article');
 assert(await evaluate("document.querySelectorAll('[data-series-depth=\"3\"]').length===2"),'three level series tree retained');
 await evaluate("document.querySelector('[data-series-collapse-all]').click()");
 assert(await evaluate("Array.from(document.querySelectorAll('[data-series-toggle]')).every(b=>b.getAttribute('aria-expanded')==='false')"),'series collapse all');
 await evaluate("document.querySelector('[data-series-expand-all]').click();document.querySelector('[data-series-excerpt]').click()");
 assert(await evaluate("document.querySelector('[data-series-excerpt]').getAttribute('aria-expanded')==='true'"),'series expansion and excerpts');
 await open('remaining-moments');await evaluate("document.querySelector('.moment-expand').click()");
 assert(await evaluate("document.querySelector('.moment-stream-text').classList.contains('is-expanded')"),'moments expand long text');
 await open('remaining-photography');
 for(const mode of ['list','grid-2','grid-3']){
  await evaluate(`document.querySelector('[data-gallery-layout-button="${mode}"]').click()`);
  assert(await evaluate(`document.querySelector('[data-gallery-layout]').dataset.galleryLayout==='${mode}'`),'photography collection '+mode);
 }
 await open('remaining-plain',390);
 assert(await evaluate("!!document.querySelector('#frmSumbit input[name=inpRevID]')&&!!document.querySelector('#txaArticle')&&!!document.querySelector('.comment-reply-link')"),'native comment fields and replies retained');
 await open('remaining-404',390);
 assert(await evaluate("document.querySelector('.nb-error-home').getAttribute('href')==='/'&&document.scripts.length===0"),'404 returns to configured home without remote scripts');
 console.log('ALL REMAINING VISUAL CHECKS PASSED');
}finally{clearTimeout(watchdog);if(ws)ws.close();edge.kill();server.close();}
