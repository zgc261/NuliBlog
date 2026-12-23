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











 const userCSS=`.code-wrapper{margin:5px 0 10px}.code-wrapper.layui-light{font-family:Courier New}.code-wrapper.layui-light::before{font-size:8px!important;line-height:20px;height:20px}.artshow .box .words .code-wrapper pre,.artshow .box .words .code-wrapper code,.artshow .box .words .code-wrapper pre *,.artshow .box .words .code-wrapper code *{font-family:"JetBrains Mono",Consolas,monospace!important;font-size:12px!important;font-variant-ligatures:none;letter-spacing:0}`;
 for(const kind of ['visual-article','remaining-project','remaining-series-article','remaining-about'])for(const width of [1440,390]){
  await open(kind,width);
  await evaluate(`(()=>{let l=document.createElement('link');l.rel='stylesheet';l.href='/zb_users/plugin/xiurr_code/assets/css/xiurr_code.min.css';document.head.appendChild(l);let w=document.querySelector('.words');w.innerHTML='<p>普通正文</p><ul><li>普通列表</li></ul><div class="code-wrapper layui-light"><div class="code-button-box"><i class="code-iconfont">&#xe600;</i></div><pre><code><ul><li><span class="hljs-keyword">const</span> n = 1;</li></ul></code></pre></div><pre class="plain-code"><code>plain code</code></pre>';window.pluginUserCSS=document.createElement('style');pluginUserCSS.textContent=${JSON.stringify(userCSS)};document.head.insertBefore(pluginUserCSS,document.head.firstChild)})()`);
  await sleep(130);
  assert(await evaluate("Array.from(document.querySelectorAll('.code-wrapper pre,.code-wrapper code,.code-wrapper pre *')).every(e=>getComputedStyle(e).fontSize==='12px'&&getComputedStyle(e).fontFamily.includes('JetBrains Mono'))"),'plugin 12px and custom font win even when loaded before theme '+kind+' '+width);
  assert(await evaluate("getComputedStyle(document.querySelector('.words>p')).fontSize==='14px'&&getComputedStyle(document.querySelector('.words>ul>li')).fontSize==='14px'"),'ordinary text and lists remain 14px '+kind+' '+width);
  assert(await evaluate("getComputedStyle(document.querySelector('.code-iconfont')).fontFamily.includes('code-font')"),'plugin toolbar icon font retained '+kind+' '+width);
  assert(await evaluate("getComputedStyle(document.querySelector('.code-wrapper'),'::before').fontSize==='8px'"),'code header retains independent 8px '+kind+' '+width);
  await evaluate("pluginUserCSS.textContent=pluginUserCSS.textContent.replaceAll('12px','16px');document.head.appendChild(pluginUserCSS)");
  assert(await evaluate("Array.from(document.querySelectorAll('.code-wrapper pre,.code-wrapper code,.code-wrapper pre *')).every(e=>getComputedStyle(e).fontSize==='16px')"),'plugin can change code size to 16px '+kind+' '+width);
  await evaluate("pluginUserCSS.remove()");
  assert(await evaluate("getComputedStyle(document.querySelector('.code-wrapper code')).fontSize==='15px'&&getComputedStyle(document.querySelector('.code-wrapper li')).fontSize==='12px'&&getComputedStyle(document.querySelector('.code-wrapper li')).fontFamily.includes('Courier New')"),'plugin default code and layui line sizes are retained '+kind+' '+width);
 }
 console.log('ALL CODE PLUGIN TYPOGRAPHY CHECKS PASSED');
}finally{clearTimeout(watchdog);if(ws)ws.close();edge.kill();server.close();}
