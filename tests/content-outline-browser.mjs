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
const watchdog=setTimeout(()=>{console.log('TIMEOUT');edge.kill();process.exit(2);},90000);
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











 await call('Network.enable');await call('Network.setBlockedURLs',{urls:['*://bdimg.share.baidu.com/*']});
 async function pause(){await sleep(380);}
 async function assertAligned(label){
  const d=await evaluate(`(()=>{let b=document.querySelector('.artshow>.box'),w=b.querySelector('.words'),s=getComputedStyle(b),r=b.getBoundingClientRect(),x=w.getBoundingClientRect();return {left:x.left-(r.left+parseFloat(s.paddingLeft)),right:(r.right-parseFloat(s.paddingRight))-x.right,text:getComputedStyle(w).textAlign,overflow:document.documentElement.scrollWidth>innerWidth+1}})()`);
  assert(Math.abs(d.left)<1&&Math.abs(d.right)<1&&d.text==='left'&&!d.overflow,label+' aligned '+JSON.stringify(d));
 }
 for(const width of [1440,768,390,320])for(const kind of ['visual-article','remaining-project','remaining-series-article','remaining-plain','remaining-about','remaining-reading','remaining-resources','remaining-photography','remaining-moment']){
  await open(kind,width);await assertAligned(kind+' '+width);
  if(['visual-article','remaining-project','remaining-series-article','remaining-plain'].includes(kind)){
   await evaluate("let b=document.querySelector('.article-toc-toggle');if(b.getAttribute('aria-expanded')==='true')b.click()");
   assert(await evaluate("(()=>{let a=document.querySelector('.artshow'),b=a.querySelector(':scope>.box');return Math.abs(a.getBoundingClientRect().left-b.getBoundingClientRect().left)<1&&Math.abs(a.getBoundingClientRect().right-b.getBoundingClientRect().right)<1})()"),'closed outline box matches whole content boundary '+kind+' '+width);
   await assertAligned('closed '+kind+' '+width);
  }
 }
 await evaluate("localStorage.setItem('NuliBlog-article-toc-open','1')");
 await open('remaining-projects');
 assert(await evaluate("!document.querySelector('.article-toc-rail')&&document.querySelectorAll('.showcase-project-copy h3').length>0"),'project card titles do not become article outline entries');
 await open('remaining-about');
 assert(await evaluate("!document.querySelector('.article-toc-rail')&&!!document.querySelector('.showcase-profile h2')"),'profile headings outside body are excluded');
 await evaluate(`document.querySelector('.words').innerHTML='<div id="xiurr_editormd_content" style="padding-left:40px;max-width:620px;margin:auto"><div id="xiurr_editormd_markdown" class="markdown-body editormd-html-preview" style="padding-left:20px"><h2>延迟渲染章节</h2><p>Markdown 正文</p></div></div>'`);await pause();
 assert(await evaluate("document.querySelectorAll('.article-toc-link').length===1&&document.querySelector('.article-toc-toggle').getAttribute('aria-expanded')==='true'"),'collection body with delayed heading receives visible outline');
 assert(await evaluate("Math.abs(document.querySelector('.words h2').getBoundingClientRect().left-document.querySelector('.words').getBoundingClientRect().left)<1"),'nested Markdown wrappers have no left offset');
 await evaluate(`document.querySelector('#xiurr_editormd_markdown').innerHTML='<h1>项目介绍</h1><h2>第一章</h2><h3>子章节</h3><h4>操作说明</h4>'`);await pause();
 assert(await evaluate("document.querySelectorAll('.article-toc-link').length===4&&document.querySelectorAll('.article-toc-rail').length===1&&Array.from(document.querySelectorAll('.article-toc-link')).every(a=>document.getElementById(decodeURIComponent(a.hash.slice(1))))"),'rerendered headings rebuild one outline with valid targets');
 await evaluate("document.querySelector('.words h2').textContent='更新后的章节名称'");await pause();
 assert(await evaluate("Array.from(document.querySelectorAll('.article-toc-link')).some(a=>a.textContent==='更新后的章节名称')"),'outline tracks heading text changes');
 await evaluate("document.querySelector('.words h2').id='late-editor-heading-id'");await pause();
 assert(await evaluate("!!document.querySelector('.article-toc-link[href=\"#late-editor-heading-id\"]')"),'outline tracks renderer-assigned heading IDs');
 await evaluate("document.querySelector('.article-toc-toggle').click();document.querySelector('.words').innerHTML='<h2>再次替换正文</h2>'");await pause();
 assert(await evaluate("document.querySelector('.article-toc-toggle').getAttribute('aria-expanded')==='false'&&!document.querySelector('.article-toc-toggle').hidden"),'rerender preserves a user-closed outline preference');
 await evaluate("document.querySelector('.words').innerHTML='<p>正文已经没有章节</p>'");await pause();
 assert(await evaluate("document.querySelector('.article-toc-toggle').hidden&&!document.querySelector('.artshow').classList.contains('has-article-toc')"),'removing headings removes empty outline and width reservation');
 await evaluate("document.querySelector('.words').innerHTML='<h2>恢复章节</h2>'");await pause();
 assert(await evaluate("!document.querySelector('.article-toc-toggle').hidden&&document.querySelectorAll('.article-toc-link').length===1"),'outline recovers after later content replacement');
 console.log('ALL CONTENT ALIGNMENT AND OUTLINE CHECKS PASSED');
}finally{clearTimeout(watchdog);if(ws)ws.close();edge.kill();server.close();}
