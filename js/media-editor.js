(function () {
    'use strict';
    var presets = {
        video: [{label:'单个视频',layout:'single',count:1},{label:'多个视频 · 单列',layout:'list',count:3},{label:'多个视频 · 两列',layout:'grid',count:4},{label:'视频播放列表 · 共用播放器',layout:'playlist',count:3}],
        audio: [{label:'单个音频',layout:'single',count:1},{label:'多个音频 · 紧凑列表',layout:'list',count:3},{label:'音频播放列表 · 共用播放器',layout:'playlist',count:3}]
    };
    var active=null,range=null,trigger=null,panel=null,watched=new WeakSet();
    function close(focus) { if(!panel)return;panel.hidden=true;if(trigger){trigger.setAttribute('aria-expanded','false');if(focus)trigger.focus();} }
    function position() {if(!trigger||panel.hidden)return;var r=trigger.getBoundingClientRect();panel.style.left=Math.max(8,Math.min(r.left,innerWidth-panel.offsetWidth-8))+'px';panel.style.top=Math.max(8,Math.min(r.bottom+5,innerHeight-panel.offsetHeight-8))+'px';}
    function insert(type,preset,files,target,point) {
        var cm=(target||active).cm,from=point||range.from,first=cm.indexFromPos(from),source=cm.getValue(),placeholder='https://example.com/'+(type==='video'?'video.mp4':'audio.mp3'),items=[];
        var count=files?files.length:preset.count;
        function field(value){return String(value||'').replace(/[\r\n\u2028\u2029]/g,' ');}
        for(var i=0;i<count;i++){
            if(files){items.push('src: '+field(files[i].url)+(type==='video'?'\nposter: ':'')+'\ntitle: '+field(files[i].name.replace(/\.[^.]+$/,''))+(type==='audio'?'\nartist: ':'')+'\ncaption: \npreload: auto\nautoplay: false');}
            else items.push('src: '+placeholder+(type==='video'?'\nposter: \ntitle: 视频标题':'\ntitle: 音频标题')+(preset.count>1?' '+(i+1):'')+(type==='audio'?'\nartist: 作者或演奏者':'')+'\ncaption: 在这里填写说明，可留空\npreload: auto\nautoplay: false');
        }
        var block=':::'+type+(preset.layout==='single'?'':' layout='+preset.layout+(preset.layout==='grid'?' columns=2':''))+'\n'+items.join('\n---\n')+'\n:::';
        var before=source.slice(0,first),after=source.slice(first),prefix=before?(before.endsWith('\n\n')?'':before.endsWith('\n')?'\n':'\n\n'):'',suffix=after.startsWith('\n\n')?'':after.startsWith('\n')?'\n':'\n\n',text=prefix+block+suffix;
        cm.operation(function(){cm.replaceRange(text,from,from,'nuliblog-media');if(files)cm.setCursor(cm.posFromIndex(first+text.length));else{var start=first+text.indexOf(placeholder);cm.setSelection(cm.posFromIndex(start),cm.posFromIndex(start+placeholder.length));}});
        close(false);cm.focus();
    }
    async function upload(type,preset){
        var editor=active,mark=editor.cm.setBookmark(range.from,{insertLeft:true});close(false);
        try{var files=await window.BitifulS4Upload.pick(type,preset.layout!=='single');if(files.length){var point=mark.find();if(point)insert(type,preset,files,editor,point);}}
        catch(error){window.alert(error.message||'上传失败，请检查插件设置。');}
        finally{mark.clear();editor.cm.focus();}
    }
    function refresh(editor) {requestAnimationFrame(function(){if(editor.resize)editor.resize();editor.cm.refresh();});}
    function bind() {
        var editor=window.ContentEditor;if(!editor||!editor.cm||!editor.editor||!editor.editor[0])return false;
        // Wait until Editor.md has finished creating its own controls and dimensions.
        if(editor.state&&editor.state.loaded===false)return false;
        var menu=editor.editor[0].querySelector('.editormd-menu');if(!menu)return false;
        var added=false;
        ['video','audio'].forEach(function(type){
            if(menu.querySelector('[data-nb-media-insert="'+type+'"]'))return;
            var item=document.createElement('li'),button=document.createElement('button');item.className='nb-media-toolbar-item';button.type='button';button.className='nb-media-insert';button.dataset.nbMediaInsert=type;button.textContent=(type==='video'?'插入视频':'插入音频')+' ▾';button.setAttribute('aria-expanded','false');button.setAttribute('aria-controls',panel.id);button.setAttribute('aria-haspopup','true');item.appendChild(button);menu.appendChild(item);added=true;
            button.addEventListener('mousedown',function(event){range={from:editor.cm.getCursor('from'),to:editor.cm.getCursor('to')};event.preventDefault();});
            button.addEventListener('click',function(){if(!panel.hidden&&trigger===button){close(false);return;}close(false);active=editor;trigger=button;range={from:editor.cm.getCursor('from'),to:editor.cm.getCursor('to')};panel.replaceChildren();presets[type].forEach(function(preset){var choice=document.createElement('button');choice.type='button';choice.textContent=preset.label;choice.dataset.nbMediaPreset=preset.layout;choice.addEventListener('click',function(){insert(type,preset);});panel.appendChild(choice);});if(window.BitifulS4Upload){var heading=document.createElement('p');heading.textContent='上传本地文件到缤纷云';panel.appendChild(heading);presets[type].forEach(function(preset){var choice=document.createElement('button');choice.type='button';choice.textContent='上传 · '+preset.label;choice.dataset.nbMediaUpload=preset.layout;choice.addEventListener('click',function(){upload(type,preset);});panel.appendChild(choice);});}var hint=document.createElement('p');hint.textContent='模板可手动替换链接；上传成功后自动填入链接。多项以 --- 分隔。';panel.appendChild(hint);panel.hidden=false;button.setAttribute('aria-expanded','true');position();panel.querySelector('button').focus();});
        });
        if(added)refresh(editor);
        if(!watched.has(menu)){
            watched.add(menu);
            // Appending controls can wrap the toolbar after Editor.md's initial measurement.
            // Keep its editing surface in sync without moving keyboard focus.
            if(window.ResizeObserver)new ResizeObserver(function(){refresh(editor);}).observe(menu);
            var wrapper=editor.cm.getWrapperElement();
            wrapper.addEventListener('click',function(){if(!editor.cm.getOption('readOnly')&&!editor.cm.hasFocus())editor.cm.focus();});
        }
        return true;
    }
    function init() {
        if(!document.getElementById('edit'))return;
        panel=document.createElement('div');panel.id='nb-media-menu';panel.className='nb-media-menu';panel.hidden=true;panel.setAttribute('role','group');panel.setAttribute('aria-label','音视频布局');document.body.appendChild(panel);
        bind();var attempts=0,timer=setInterval(function(){if(bind()||++attempts>=150)clearInterval(timer);},200);
        // Watch only structural changes; typing and preview updates must not repeatedly bind controls.
        var pending;if(window.MutationObserver)new MutationObserver(function(changes){if(!changes.some(function(change){return Array.from(change.addedNodes).some(function(node){return node.nodeType===1&&(node.matches('.editormd-menu,.editormd-toolbar')||node.querySelector('.editormd-menu'));});}))return;clearTimeout(pending);pending=setTimeout(bind,50);}).observe(document.getElementById('edit'),{childList:true,subtree:true});
        document.addEventListener('mousedown',function(event){if(!panel.hidden&&!panel.contains(event.target)&&event.target!==trigger)close(false);});
        document.addEventListener('focusin',function(event){if(!panel.hidden&&event.target!==trigger&&!panel.contains(event.target))close(false);});
        document.addEventListener('keydown',function(event){if(panel.hidden)return;if(event.key==='Escape'){event.preventDefault();close(true);}else if(event.key==='ArrowDown'||event.key==='ArrowUp'){var buttons=Array.from(panel.querySelectorAll('button')),index=buttons.indexOf(document.activeElement);event.preventDefault();buttons[(index+(event.key==='ArrowDown'?1:-1)+buttons.length)%buttons.length].focus();}});
        window.addEventListener('resize',position);window.addEventListener('scroll',function(event){if(panel.hidden||panel.contains(event.target))return;var rect=trigger.getBoundingClientRect();if(rect.bottom<0||rect.top>innerHeight)close(false);else position();},true);
    }
    if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
