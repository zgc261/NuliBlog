(function(){
    'use strict';
    var presets=[{label:'竖排图片',args:'layout=single',count:2},{label:'三列网格',args:'layout=grid columns=3',count:3},{label:'上下 · 一张主图＋三张细节图',args:'layout=feature main=1 columns=3',count:4},{label:'上下 · 两张主图＋四张细节图',args:'layout=feature main=2 columns=4',count:6},{label:'上下 · 两张主图＋三张细节图',args:'layout=feature main=2 columns=3',count:5},{label:'上下 · 一张主图＋两张细节图',args:'layout=feature main=1 columns=2',count:3},{label:'左右 · 左一张主图＋右两张细节图',args:'layout=feature main=1 columns=2 direction=horizontal',count:3},{label:'左右 · 左一张主图＋右三张细节图',args:'layout=feature main=1 columns=3 direction=horizontal',count:4}];
    var active=null,range=null,trigger=null,panel=document.createElement('div');panel.className='nb-gallery-menu';panel.hidden=true;panel.setAttribute('role','group');panel.setAttribute('aria-label','图库布局');panel.id='nb-gallery-menu';
    presets.forEach(function(preset,index){var button=document.createElement('button');button.type='button';button.textContent=preset.label;button.dataset.galleryPreset=String(index);panel.appendChild(button);button.addEventListener('click',function(){insert(preset);});});
    var hint=document.createElement('p');hint.textContent='选中 Markdown 图片可直接包裹布局；插入后修改图片链接。';panel.appendChild(hint);
    var status=document.createElement('p');status.className='nb-gallery-editor-status';status.setAttribute('role','status');status.setAttribute('aria-live','polite');panel.appendChild(status);
    function close(focus){panel.hidden=true;if(trigger){trigger.setAttribute('aria-expanded','false');if(focus)trigger.focus();}}
    function position(){if(!trigger||panel.hidden)return;var rect=trigger.getBoundingClientRect();panel.style.left=Math.max(8,Math.min(rect.left,innerWidth-panel.offsetWidth-8))+'px';panel.style.top=Math.max(8,Math.min(rect.bottom+5,innerHeight-panel.offsetHeight-8))+'px';}
    function snapshot(editor){var cm=editor.cm;return {from:cm.getCursor('from'),to:cm.getCursor('to')};}
    function insert(preset){
        if(!active||!range)return;var cm=active.cm,from=range.from,to=range.to,selected=cm.getRange(from,to),content=selected.trim(),fresh=!content;
        if(content&&!window.NuliBlogGallery.imagesOnly(content)){status.textContent='请仅选择 Markdown 图片和空行；选中的文字未被修改。';return;}
        if(fresh){var photos=[];for(var i=0;i<preset.count;i++){var label=preset.args.indexOf('feature')>=0?(i<Number((/main=(\d)/.exec(preset.args)||[])[1]||1)?'整机主图':'细节图'):'图片';photos.push('!['+label+' '+(i+1)+'](图片链接 "图片说明")');}content=photos.join('\n');}
        var source=cm.getValue(),first=cm.indexFromPos(from),last=cm.indexFromPos(to),before=source.slice(0,first),after=source.slice(last);
        var prefix=before?(before.endsWith('\n\n')?'':before.endsWith('\n')?'\n':'\n\n'):'',suffix=after?(after.startsWith('\n\n')?'':after.startsWith('\n')?'\n':'\n\n'):'\n';
        var text=prefix+':::gallery '+preset.args+'\n'+content+'\n:::'+suffix;
        cm.operation(function(){cm.replaceRange(text,from,to,'nuliblog-gallery');var placeholder=fresh?text.indexOf('图片链接'):-1;if(placeholder>=0)cm.setSelection(cm.posFromIndex(first+placeholder),cm.posFromIndex(first+placeholder+4));else cm.setCursor(cm.posFromIndex(first+text.length));});
        close(false);cm.focus();
    }
    function bind(){
        var editor=window.ContentEditor;if(!editor||!editor.cm||!editor.editor||!editor.editor[0])return false;
        var menu=editor.editor[0].querySelector('.editormd-menu');if(!menu||menu.querySelector('[data-nb-gallery-insert]'))return !!menu;
        var item=document.createElement('li'),button=document.createElement('button');item.className='nb-gallery-toolbar-item';button.type='button';button.dataset.nbGalleryInsert='';button.className='nb-gallery-insert';button.textContent='▧ 插入图库';button.title='插入图库，或为选中的 Markdown 图片设置布局';button.setAttribute('aria-expanded','false');button.setAttribute('aria-controls',panel.id);item.appendChild(button);
        var image=menu.querySelector('[name=image]'),imageItem=image&&image.closest('li');if(imageItem)imageItem.after(item);else menu.appendChild(item);
        button.addEventListener('mousedown',function(event){range=snapshot(editor);event.preventDefault();});
        button.addEventListener('click',function(){if(!panel.hidden&&trigger===button){close(false);return;}active=editor;range=snapshot(editor);trigger=button;status.textContent='';panel.hidden=false;button.setAttribute('aria-expanded','true');position();panel.querySelector('[data-gallery-preset="4"]').focus();});
        return true;
    }
    function init(){
        if(!document.getElementById('edit'))return;document.body.appendChild(panel);
        var attempts=0,timer=setInterval(function(){if(bind()||++attempts>=150)clearInterval(timer);},200);bind();
        var pending;if(window.MutationObserver)new MutationObserver(function(){clearTimeout(pending);pending=setTimeout(bind,100);}).observe(document.body,{childList:true,subtree:true});
        document.addEventListener('mousedown',function(event){if(!panel.hidden&&!panel.contains(event.target)&&event.target!==trigger)close(false);});
        panel.addEventListener('keydown',function(event){var buttons=Array.from(panel.querySelectorAll('button')),i=buttons.indexOf(document.activeElement);if(event.key==='Escape'){event.preventDefault();close(true);}else if(event.key==='ArrowDown'||event.key==='ArrowUp'){event.preventDefault();buttons[(i+(event.key==='ArrowDown'?1:-1)+buttons.length)%buttons.length].focus();}});
        document.addEventListener('keydown',function(event){if(event.key==='Escape'&&!panel.hidden){event.preventDefault();close(true);}});
        document.addEventListener('focusin',function(event){if(!panel.hidden&&event.target!==trigger&&!panel.contains(event.target))close(false);});
        window.addEventListener('resize',position);window.addEventListener('scroll',function(){close(false);},true);
    }
    if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
