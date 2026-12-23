// Run from the site root after visual-samples.php; requires Node 22+ and Microsoft Edge.
import fs from 'node:fs';import path from 'node:path';import os from 'node:os';import http from 'node:http';import {spawn} from 'node:child_process';
const work=path.join(os.tmpdir(),'nuliblog-showcase-tests'),theme=path.resolve('zb_users/theme/NuliBlog');
const sleep=ms=>new Promise(r=>setTimeout(r,ms));
const server=http.createServer((req,res)=>{let pathname=new URL(req.url,'http://localhost').pathname;
 if(['/zb_system/script/c_html_js_add.php','/zb_system/script/zblogphp.js'].includes(pathname)){res.setHeader('Content-Type','text/javascript');res.end("window.zbp={plugin:{unbind:function(){},on:function(){}}};window.bloghost='/';");return;}
 let file=((pathname.endsWith('.html')&&pathname!=='/ErrorPages/404.html')||/media-(?:photo-\d|small)\.png$/.test(pathname))?path.join(work,path.basename(pathname)):path.resolve('.'+pathname);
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











 async function readyImages(){for(let i=0;i<60;i++){if(await evaluate("Array.from(document.querySelectorAll('.words img')).every(i=>i.complete&&i.naturalWidth>0)"))break;await sleep(50);}await sleep(120);}
 for(const width of [1440,1100,768,390,320]){
  await open('remaining-series-article',width);
  assert(await evaluate("Math.abs(document.querySelector('.words').getBoundingClientRect().left-document.querySelector('.series-catalogue').getBoundingClientRect().left)<1"),'series introduction aligns with catalogue '+width);
  assert(await evaluate("!!document.querySelector('[data-series-show-excerpts]')&&!!document.querySelector('[data-series-hide-excerpts]')"),'bulk summary controls '+width);
  await evaluate("document.querySelector('[data-series-collapse-all]').click();document.querySelector('[data-series-show-excerpts]').click()");
  assert(await evaluate("Array.from(document.querySelectorAll('[data-series-excerpt]')).every(b=>b.getAttribute('aria-expanded')==='true'&&!document.getElementById(b.getAttribute('aria-controls')).hidden)&&Array.from(document.querySelectorAll('[data-series-toggle]')).every(b=>b.getAttribute('aria-expanded')==='false')"),'show summaries preserves folded branches '+width);
  await evaluate("document.querySelector('[data-series-expand-all]').click();document.querySelector('[data-series-hide-excerpts]').click()");
  assert(await evaluate("Array.from(document.querySelectorAll('[data-series-excerpt]')).every(b=>b.getAttribute('aria-expanded')==='false'&&document.getElementById(b.getAttribute('aria-controls')).hidden)"),'hide all summaries '+width);
  assert(await evaluate('document.documentElement.scrollWidth<=innerWidth+1'),'series controls fit '+width);
 }
 for(const kind of ['visual-article','remaining-project','remaining-series-article']){
  await open(kind);await evaluate("let b=document.querySelector('.article-toc-toggle');if(b.getAttribute('aria-expanded')!=='true')b.click()");await sleep(100);
  const before=await evaluate("document.querySelector('.words').getBoundingClientRect().width");
  const menu=await evaluate("document.documentElement.classList.contains('nav-expanded')");
  await evaluate("document.querySelector('.article-toc-toggle').click()");await sleep(100);
  const after=await evaluate("document.querySelector('.words').getBoundingClientRect().width");
  assert(after>before+150,'closed TOC releases width '+kind+' '+before+' -> '+after);
  assert(await evaluate(`document.documentElement.classList.contains('nav-expanded')===${menu}`),'closing TOC preserves menu preference '+kind);
  assert(await evaluate("(()=>{let b=document.querySelector('.artshow>.box'),w=document.querySelector('.words'),s=getComputedStyle(b);return Math.abs(w.getBoundingClientRect().right-(b.getBoundingClientRect().right-parseFloat(s.paddingRight)))<1})()"),'content reaches right inner edge '+kind);
 }
 for(const width of [768,390,320]){
  await open('visual-article',width);await evaluate("let b=document.querySelector('.article-toc-toggle');if(b.getAttribute('aria-expanded')==='true')b.click()");
  assert(await evaluate('document.documentElement.scrollWidth<=innerWidth+1'),'closed TOC fits narrow screen '+width);
 }
 await open('visual-photo');await readyImages();
 assert(await evaluate("(()=>{let a=document.querySelector('.photo-frame>a').getBoundingClientRect(),c=document.querySelector('.photo-frame figcaption').getBoundingClientRect();return Math.abs(a.width/c.width-4)<.02})()"),'photography 80/20 desktop split');
 await open('visual-photo',390);await readyImages();
 assert(await evaluate("document.querySelector('.photo-frame figcaption').getBoundingClientRect().top>=document.querySelector('.photo-frame img').getBoundingClientRect().bottom"),'mobile captions remain below photos');
 for(const width of [1440,768,390,320]){
  await open('remaining-about',width);
  await evaluate(`document.querySelector('.words').innerHTML='<div id="xiurr_editormd_content" style="overflow-y:hidden"><div class="markdown-body editormd-html-preview"><p>正文图片</p><p><img src="/zb_users/upload/2024/12/202412021733145482213443.jpg" style="max-width:100%" alt="原图"></p><div class="table-scroll"><table style="min-width:2000px"><tbody><tr><td>宽表格</td><td>局部滚动</td></tr></tbody></table></div><pre style="overflow:auto"><code>'+('long_code_'.repeat(150))+'</code></pre></div></div>'`);
  await readyImages();
  assert(await evaluate("document.querySelector('#xiurr_editormd_content').scrollWidth<=document.querySelector('#xiurr_editormd_content').clientWidth"),'Editor.md image container has no horizontal overflow '+width);
  assert(await evaluate("getComputedStyle(document.querySelector('.words pre')).overflowX==='auto'"),'code keeps its local overflow setting '+width);
  assert(await evaluate("document.querySelector('.table-scroll').scrollWidth>document.querySelector('.table-scroll').clientWidth&&getComputedStyle(document.querySelector('.table-scroll')).overflowX==='auto'"),'wide tables retain local scrolling '+width);
  assert(await evaluate("document.querySelector('.words a.nb-image-open').getAttribute('data-gallery-open')!==null"),'image viewing retained '+width);
 }
 await call('Page.navigate',{url:base+'/ErrorPages/404.html'});await sleep(150);
 assert(await evaluate("document.querySelector('.nb-error-home')?.getAttribute('href')==='/'&&document.querySelector('h1')?.textContent.includes('没有找到')"),'server-level static 404 shares theme design');
 assert(await evaluate("getComputedStyle(document.querySelector('.nb-error-home')).backgroundColor==='rgb(14, 56, 177)'"),'static 404 loads absolute theme asset path');
 console.log('ALL LAYOUT FIX CHECKS PASSED');
}finally{clearTimeout(watchdog);if(ws)ws.close();edge.kill();server.close();}
