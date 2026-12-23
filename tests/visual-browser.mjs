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


 async function open(file,width=1440){await call('Emulation.setDeviceMetricsOverride',{width,height:1000,deviceScaleFactor:1,mobile:width<768});await call('Page.navigate',{url:base+'/'+file+'.html'});for(let i=0;i<80;i++){if(await evaluate("document.readyState==='complete' && !!document.querySelector('[data-showcase],#nb-showcase-form,.artlist,.words')"))break;await sleep(40);}await sleep(240);}










 for(const width of [1440,1100,768,390,320])for(const kind of ['home','article','photo']){
  await open('visual-'+kind,width);await evaluate("document.fonts.ready.then(()=>true)");await sleep(160);
  assert(await evaluate(`document.documentElement.dataset.nbVisual==='${kind}'`),'correct sample scope '+kind+' '+width);
  assert(await evaluate('document.documentElement.scrollWidth<=innerWidth+1'),'no page overflow '+kind+' '+width);
  if(kind==='home'){
   assert(await evaluate("getComputedStyle(document.querySelector('.post-excerpt')).fontSize==='14px'"),'14px home excerpt '+width);
   assert(await evaluate("getComputedStyle(document.querySelector('.toplist h2 a')).color==='rgb(14, 56, 177)'"),'pinned blue title '+width);
   assert(await evaluate("getComputedStyle(document.querySelector('.post-entry')).borderBottomStyle==='dashed'"),'dashed list separators '+width);
  }
  if(kind==='article'){
   assert(await evaluate("getComputedStyle(document.querySelector('.words p')).fontSize==='14px'&&getComputedStyle(document.querySelector('.words li')).fontSize==='14px'"),'consistent 14px prose and list '+width);
   assert(await evaluate("getComputedStyle(document.querySelector('.post-page-title h1')).textAlign==='left'&&getComputedStyle(document.querySelector('.post-page-title .rel')).backgroundColor==='rgba(0, 0, 0, 0)'"),'calm left aligned article header '+width);
   assert(await evaluate("getComputedStyle(document.querySelector('.words th')).borderBottomWidth==='2px'&&getComputedStyle(document.querySelector('.words td')).borderLeftWidth==='0px'"),'minimal table preserved '+width);
   assert(await evaluate("!!document.querySelector('.article-toc-toggle')&&document.querySelector('.article-toc-list').children.length===3"),'article TOC retained '+width);
  }
  if(kind==='photo'){
   assert(await evaluate("document.querySelectorAll('.photo-layout-tools [data-photo-layout]').length===5"),'five photography modes retained '+width);
   assert(await evaluate("getComputedStyle(document.querySelector('.special-post-heading')).backgroundColor==='rgba(0, 0, 0, 0)'"),'unboxed photo introduction '+width);
   assert(await evaluate("document.querySelector('.photo-frame figcaption').textContent.includes('日落之前')"),'photo descriptions retained '+width);
  }
  if(width===1440||width===390){
   if(kind==='article'&&width===390)await evaluate("(()=>{let b=document.querySelector('.article-toc-toggle');if(b.getAttribute('aria-expanded')==='true')b.click()})()");
   await evaluate("document.querySelector('link[href*=\"visual-system.css\"]').disabled=true");await sleep(180);
   const before=await call('Page.captureScreenshot',{format:'png'});fs.writeFileSync(path.join(work,'audit-before-'+kind+'-'+width+'.png'),Buffer.from(before.data,'base64'));
   await evaluate("document.querySelector('link[href*=\"visual-system.css\"]').disabled=false");await sleep(180);
   const shot=await call('Page.captureScreenshot',{format:'png'});fs.writeFileSync(path.join(work,'audit-after-'+kind+'-'+width+'.png'),Buffer.from(shot.data,'base64'));
  }
 }

 await open('visual-photo-banner');
 assert(await evaluate("!!document.querySelector('.special-post-heading .heading-art img')&&getComputedStyle(document.querySelector('.special-post-heading')).backgroundColor!=='rgba(0, 0, 0, 0)'"),'configured photography banner retained');
 await open('visual-article');
 await evaluate("(()=>{let b=document.querySelector('.article-toc-toggle');if(b.getAttribute('aria-expanded')!=='true')b.click();if(!document.documentElement.classList.contains('nav-expanded'))document.querySelector('.homelink').click()})()");await sleep(200);
 assert(await evaluate("document.documentElement.classList.contains('nav-expanded')&&document.querySelector('.artshow').classList.contains('article-toc-visible')&&document.documentElement.scrollWidth<=innerWidth+1"),'expanded navigation and TOC coexist without overflow');
 await evaluate("document.querySelector('.words [data-gallery-open]').click()");await sleep(150);
 assert(await evaluate("document.querySelector('.showcase-lightbox').open&&getComputedStyle(document.querySelector('.showcase-lightbox')).borderWidth==='0px'"),'frameless viewer retained');
 await evaluate("document.querySelector('[data-lightbox-close]').click()");
 await open('visual-base');
 assert(await evaluate("document.documentElement.dataset.nbVisual==='collection'&&document.documentElement.classList.contains('nb-visual-sample')"),'collection templates join visual system');
 console.log('VISUAL SAMPLE CHECKS COMPLETE');
}finally{clearTimeout(watchdog);if(ws)ws.close();edge.kill();server.close();}
