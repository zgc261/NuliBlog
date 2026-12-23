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











 for(const width of [1440,1100,768,390,320]){
  await open('remaining-resources',width);await evaluate('document.fonts.ready.then(()=>true)');
  assert(await evaluate('document.documentElement.scrollWidth<=innerWidth+1'),'resources no overflow '+width);
  assert(await evaluate("!!document.querySelector('.resource-filter-bar [data-filter-count]')&&document.querySelectorAll('.resource-card-heading').length===8&&document.querySelectorAll('.resource-card-footer').length===8"),'filter statistics and card structure '+width);
  assert(await evaluate("getComputedStyle(document.querySelector('.showcase-filter-tabs button[aria-pressed=true]')).backgroundColor==='rgb(255, 255, 255)'&&getComputedStyle(document.querySelector('.resource-filter-bar')).backgroundColor==='rgb(243, 245, 250)'"),'reference gray tray and white selected tab '+width);
  assert(await evaluate("getComputedStyle(document.querySelector('.resource-card-heading h2')).color==='rgb(32, 44, 62)'&&getComputedStyle(document.querySelector('.resource-card-description')).fontSize==='14px'"),'neutral title and 14px description '+width);
  assert(await evaluate("Array.from(document.querySelectorAll('.showcase-resource-card')).every(a=>a.tagName==='A'&&a.target==='_blank'&&a.rel.includes('noopener')&&a.querySelector('.resource-card-launch'))"),'whole-card external links remain safe '+width);
  if(width<=600)assert(await evaluate("getComputedStyle(document.querySelector('.extra-resources')).gridTemplateColumns.split(' ').length===1"),'mobile cards use one column '+width);
  if(width===1440||width===390){
   if(width===1440)await evaluate("document.querySelector('button[data-view-mode=\"3\"]').click()");
   const shot=await call('Page.captureScreenshot',{format:'png'});fs.writeFileSync(path.join(work,'resource-tools-'+width+'.png'),Buffer.from(shot.data,'base64'));
  }
 }
 await open('remaining-resources');
 for(const mode of ['2','3','4']){
  await evaluate(`document.querySelector('button[data-view-mode="${mode}"]').click()`);
  assert(await evaluate(`getComputedStyle(document.querySelector('.extra-resources')).gridTemplateColumns.split(' ').length===${mode}`),'resource columns '+mode);
 }
 await evaluate("document.querySelector('[data-filter-group=\"开发工具\"]').click()");
 assert(await evaluate("document.querySelectorAll('[data-showcase-card]:not([hidden])').length===4&&document.querySelector('[data-filter-count]').textContent.includes('4 / 8')"),'group filter and inline count update');
 await evaluate("var s=document.querySelector('[data-showcase-search]');s.value='2';s.dispatchEvent(new Event('input'))");
 assert(await evaluate("document.querySelectorAll('[data-showcase-card]:not([hidden])').length===1"),'search intersects current category');
 await evaluate("var s=document.querySelector('[data-showcase-search]');s.value='不存在';s.dispatchEvent(new Event('input'))");
 assert(await evaluate("!document.querySelector('[data-filter-empty]').hidden&&document.querySelector('[data-filter-count]').textContent.includes('0 / 8')"),'no-result message and count');
 await evaluate("document.querySelector('[data-filter-group=\"\"]').click();var s=document.querySelector('[data-showcase-search]');s.value='学习资源';s.dispatchEvent(new Event('input'))");
 assert(await evaluate("document.querySelectorAll('[data-showcase-card]:not([hidden])').length===4"),'search includes category names');
 await open('remaining-resources');assert(await evaluate("document.querySelector('[data-showcase=resources]').dataset.viewMode==='4'"),'view preference retained');
 await open('remaining-reading');
 assert(await evaluate("!document.querySelector('link[href*=\"resources.css\"]')&&!document.querySelector('.resource-filter-bar')"),'resource design does not leak into other collections');
 console.log('ALL RESOURCE STYLE CHECKS PASSED');
}finally{clearTimeout(watchdog);if(ws)ws.close();edge.kill();server.close();}
