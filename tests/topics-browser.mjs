// Run from the site root after visual-samples.php; requires Node 22+ and Microsoft Edge.
import fs from 'node:fs';import path from 'node:path';import os from 'node:os';import http from 'node:http';import {spawn,spawnSync} from 'node:child_process';
const work=path.join(os.tmpdir(),'nuliblog-showcase-tests'),theme=path.resolve('zb_users/theme/NuliBlog');
const sleep=ms=>new Promise(r=>setTimeout(r,ms));
fs.mkdirSync(work,{recursive:true});
const php=process.env.PHP_BINARY||'C:/Users/79811/AppData/Local/Temp/bitiful-s4-tests/php/php.exe',fixture=path.join(theme,'tests/topics-test.php');
function cli(mode,extra=[],env={}){const r=spawnSync(php,['-n',fixture,mode,...extra],{encoding:'utf8',windowsHide:true,env:{...process.env,...env}});if(r.status!==0)throw Error(r.stderr||r.stdout||'PHP fixture failed');return r.stdout;}
cli('render');fs.writeFileSync(path.join(work,'topics-full-admin.html'),cli('admin'));

const server=http.createServer((req,res)=>{let pathname=new URL(req.url,'http://localhost').pathname;
 if(['/zb_system/script/c_html_js_add.php','/zb_system/script/zblogphp.js'].includes(pathname)){res.setHeader('Content-Type','text/javascript');res.end("window.zbp={plugin:{unbind:function(){},on:function(){}}};window.bloghost='/';");return;}
 if(pathname==='/zb_users/theme/NuliBlog/topics-api.php'){res.setHeader('Content-Type','application/json');res.end(cli('api:'+new URL(req.url,'http://localhost').searchParams.toString()));return;}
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

 async function open(file,width=1440){await call('Emulation.setDeviceMetricsOverride',{width,height:1000,deviceScaleFactor:1,mobile:width<768});await call('Page.navigate',{url:base+'/'+file+'.html'});for(let i=0;i<80;i++){if(await evaluate("document.readyState==='complete' && !!document.querySelector('.topic-collection,[data-topic-admin]')"))break;await sleep(50);}await sleep(180);}
 await open('topic-6000');
 assert(await evaluate("document.querySelectorAll('.topic-card').length===4&&document.querySelector('.topic-card').textContent.includes('收音机设备')"),'public cards, featured priority and stale target filtering');
 assert(await evaluate("!document.querySelector('.topic-card [data-gallery-open]')&&Array.from(document.querySelectorAll('.topic-card')).every(a=>a.matches('a[href]'))"),'whole cards are links, not photo viewers');
 for(const width of [1440,1100,768,390,320]){
  await call('Emulation.setDeviceMetricsOverride',{width,height:1100,deviceScaleFactor:1,mobile:width<768});await sleep(120);
  assert(await evaluate("document.documentElement.scrollWidth<=innerWidth"),'no overflow '+width);
  assert(await evaluate(`Math.abs(document.querySelector('.topic-cover').getBoundingClientRect().height-${width<=600?168:200})<1`),'short cover height independent of width '+width);
 }
 await open('topic-6000',1440);await evaluate("document.querySelector('[data-topic-view-button=grid3]').click()");
 assert(await evaluate("document.querySelector('[data-topic-view]').dataset.topicView==='grid3'&&getComputedStyle(document.querySelector('.topic-grid')).gridTemplateColumns.split(' ').length===3"),'three-column mode works');
 await open('topic-6001');assert(await evaluate("document.querySelector('[data-topic-view]').dataset.topicView==='grid2'"),'another topic keeps independent default');
 await open('topic-6000');assert(await evaluate("document.querySelector('[data-topic-view]').dataset.topicView==='grid3'"),'view preference persists per page');
 await evaluate("document.querySelector('[data-topic-view-button=list]').click()");
 assert(await evaluate("getComputedStyle(document.querySelector('.topic-card')).display==='grid'&&getComputedStyle(document.querySelector('.topic-grid')).gridTemplateColumns.split(' ').length===1"),'list uses cover beside description');
 await evaluate("document.querySelector('[data-filter-group=在线收听]').click()");
 assert(await evaluate("document.querySelectorAll('.topic-card:not([hidden])').length===1&&document.querySelector('.topic-card:not([hidden])').textContent.includes('在线电台')"),'group filtering');
 await evaluate("document.querySelector('[data-showcase-search]').value='不存在';document.querySelector('[data-showcase-search]').dispatchEvent(new Event('input',{bubbles:true}))");
 assert(await evaluate("!document.querySelector('[data-filter-empty]').hidden&&document.querySelectorAll('.topic-card:not([hidden])').length===0"),'search and group compose with empty result');
 await evaluate("document.querySelector('[data-showcase-search]').value='';document.querySelector('[data-showcase-search]').dispatchEvent(new Event('input',{bubbles:true}));document.querySelector('[data-filter-group]').click();document.querySelector('[data-topic-view-button=grid2]').click()");
 fs.writeFileSync(path.join(work,'topics-desktop.png'),Buffer.from((await call('Page.captureScreenshot',{format:'png',captureBeyondViewport:true})).data,'base64'));
 await call('Emulation.setDeviceMetricsOverride',{width:390,height:1000,deviceScaleFactor:1,mobile:true});await sleep(200);
 fs.writeFileSync(path.join(work,'topics-mobile.png'),Buffer.from((await call('Page.captureScreenshot',{format:'png',captureBeyondViewport:true})).data,'base64'));
 await open('topics-full-admin');
 assert(await evaluate("document.querySelector('.nb-save').hidden"),'save bar hidden before edits');
 assert(await evaluate("document.querySelectorAll('#nb-topic').length===1&&!!document.querySelector('.nb-tabs a[href$=nb-topic]')"),'one topic tab and panel in full native settings');
 await evaluate("document.querySelector('.nb-tabs a[href$=nb-topic]').click()");
 assert(await evaluate("document.querySelectorAll('[data-topic-admin-row]').length===2&&Array.from(document.querySelectorAll('[data-topic-admin-row]')).every(e=>!e.open)"),'saved topics start collapsed');
 await evaluate("document.querySelector('[data-topic-add]').click()");
 await sleep(80);
 assert(await evaluate("!document.querySelector('.nb-save').hidden"),'adding a topic reveals unsaved changes');

 assert(await evaluate("document.querySelectorAll('[data-topic-admin-row]').length===3&&document.querySelectorAll('[data-topic-admin-row]')[2].open"),'add topic expands new configuration');
 await evaluate("document.querySelectorAll('[data-topic-admin-row]')[2].querySelector('[data-topic-remove]').click();document.querySelector('[data-topic-admin-row]').open=true;document.querySelector('[data-topic-add-item]').click()");
 await evaluate("Array.from(document.querySelectorAll('[data-topic-item]')).at(-2)");
 await evaluate("Array.from(document.querySelector('[data-topic-admin-row]').querySelectorAll('[data-topic-item]')).at(-1).querySelector('[data-topic-pick]').click()");
 for(let i=0;i<60;i++){if(await evaluate("document.querySelector('.nb-topic-search-results').children.length>0"))break;await sleep(50);}
 await evaluate("document.querySelector('.nb-topic-search-dialog input').value='6005';document.querySelector('.nb-topic-search-dialog form').requestSubmit()");
 for(let i=0;i<60;i++){if(await evaluate("document.querySelector('.nb-topic-search-results').textContent.includes('#6005')"))break;await sleep(50);}
 await evaluate("document.querySelector('.nb-topic-search-results button').click()");
 assert(await evaluate("Array.from(document.querySelector('[data-topic-admin-row]').querySelectorAll('[data-topic-item]')).at(-1).querySelector('[data-topic-item-field=post_id]').value==='6005'"),'search selects published page by ID');
 await evaluate("const row=document.querySelector('[data-topic-admin-row]');row.querySelector('[data-topic-field=name]').value='广播入口';row.querySelector('[data-topic-field=name]').dispatchEvent(new Event('input',{bubbles:true}));Array.from(row.querySelectorAll('[data-topic-item]')).at(-1).querySelector('[data-topic-action=up]').click()");
 assert(await evaluate("document.querySelector('[data-topic-admin-row]').querySelectorAll('[data-topic-item]')[5].querySelector('[data-topic-item-field=post_id]').value==='6005'"),'nested reordering keeps ID and position');
 assert(await evaluate("document.querySelector('.nb-topic-item[open] .nb-edit-group') !== null"),'open topic item groups its fields');
 const encoded=await evaluate("new URLSearchParams(new FormData(document.getElementById('nb-showcase-form'))).toString()");
 const input=path.join(work,'topics-submit.txt'),saved=path.join(work,'topics-saved-'+Date.now()+'.json');fs.writeFileSync(input,encoded);cli('save',[input],{NB_SERIES_SAVE_FILE:saved});
 const stored=JSON.parse(fs.readFileSync(saved,'utf8'));
 assert(stored.topics.length===2&&stored.topics[0].name==='广播入口'&&stored.topics[0].items.some(item=>item.post_id===6005),'actual settings save preserves nested edits and unrelated topics');
 const invalid=new URLSearchParams(encoded);invalid.set('showcase[topics][1][page_id]','6000');fs.writeFileSync(input,invalid.toString());
 const rejected=cli('save',[input],{NB_SERIES_SAVE_FILE:saved+'-rejected'});
 assert(!fs.existsSync(saved+'-rejected')&&rejected.includes('一个页面只能关联')&&rejected.includes('广播入口'),'invalid save preserves submitted edits and does not overwrite configuration');
 for(const query of ['token=bad','token=valid&denied=1','token=valid&method=POST','token=valid&mode=bad'])assert(JSON.parse(cli('api:'+query)).error,'API rejects '+query);
 console.log('ALL TOPIC CHECKS PASSED');
}finally{clearTimeout(watchdog);if(ws)ws.close();edge.kill();server.close();}
