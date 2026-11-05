(function(){
    'use strict';
    var root=document.querySelector('[data-series-admin]'),form=document.getElementById('nb-showcase-form');if(!root||!form)return;
    var list=root.querySelector('[data-series-list]'),serial=0;
    function direct(node,selector){return Array.from(node.children).filter(function(item){return item.matches(selector);});}
    function rows(){return direct(list,'[data-series-row]');}
    function nodes(row){return direct(row.querySelector('[data-series-nodes]'),'[data-series-node]');}
    function field(node,name){return node.querySelector('[data-node-field='+name+']');}
    function title(node){return field(node,'title').value.trim()||(Number(field(node,'article_id').value)?node.querySelector('[data-node-article-label]').textContent:'新目录');}
    function used(row){return new Set(nodes(row).map(function(n){return Number(field(n,'article_id').value);}).filter(Boolean));}
    function message(row,text){row.querySelector('[data-series-message]').textContent=text;}
    function key(){return 'n'+Date.now().toString(36)+'_'+(++serial);}
    function info(row){
        var all=nodes(row),map=new Map(),children=new Map(),depth=new Map(),paths=new Map(),ordered=[],seen=new Set();
        all.forEach(function(node){var id=node.dataset.nodeId;map.set(id,node);var parent=node.dataset.parent||'';if(!children.has(parent))children.set(parent,[]);children.get(parent).push(node);});
        function walk(parent,level,prefix){(children.get(parent)||[]).forEach(function(node,i){var id=node.dataset.nodeId;if(seen.has(id))return;seen.add(id);depth.set(id,level);paths.set(id,prefix.concat(i+1).join('.'));ordered.push(node);walk(id,level+1,prefix.concat(i+1));});}
        walk('',1,[]);all.forEach(function(node){if(ordered.indexOf(node)<0){ordered.push(node);depth.set(node.dataset.nodeId,1);paths.set(node.dataset.nodeId,'?');}});
        function subtree(node){var result=[],visited=new Set();function gather(n){var id=n.dataset.nodeId;if(visited.has(id))return;visited.add(id);result.push(n);(children.get(id)||[]).forEach(gather);}gather(node);return result;}
        function height(node){var base=depth.get(node.dataset.nodeId)||1;return Math.max.apply(null,subtree(node).map(function(n){return (depth.get(n.dataset.nodeId)||base)-base+1;}));}
        return {all:all,map:map,children:children,depth:depth,paths:paths,ordered:ordered,subtree:subtree,height:height};
    }
    function parentOptions(row,node,full,data){
        data=data||info(row);var select=field(node,'parent'),parent=node.dataset.parent||'',option=document.createElement('option');option.value='';option.textContent='一级目录（无父级）';select.replaceChildren(option);
        var excluded=new Set(data.subtree(node).map(function(n){return n.dataset.nodeId;})),height=data.height(node);
        (full?data.ordered:(data.map.has(parent)?[data.map.get(parent)]:[])).forEach(function(candidate){var id=candidate.dataset.nodeId;if(excluded.has(id)||data.depth.get(id)+height>3)return;var item=document.createElement('option');item.value=id;item.textContent=data.paths.get(id)+' '+title(candidate).slice(0,60);select.appendChild(item);});
        if(parent&&!Array.from(select.options).some(function(o){return o.value===parent;})){var invalid=document.createElement('option');invalid.value=parent;invalid.textContent='原父目录不可用，请重选';select.appendChild(invalid);}select.value=parent;
    }
    function refresh(){
        rows().forEach(function(row,index){
            var prefix='showcase[series]['+index+']';row.querySelectorAll('[data-series-field]').forEach(function(input){input.name=prefix+'['+input.dataset.seriesField+']';});
            row.querySelector('[data-series-label]').textContent=row.querySelector('[data-hub-label]').textContent;
            var data=info(row),container=row.querySelector('[data-series-nodes]');data.ordered.forEach(function(node){container.appendChild(node);});
            data.ordered.forEach(function(node,i){var id=node.dataset.nodeId,level=data.depth.get(id),siblings=data.children.get(node.dataset.parent||'')||[],position=siblings.indexOf(node);
                node.style.setProperty('--node-depth',String(Math.min(level,3)));node.dataset.nodeDepth=String(level);node.querySelector('[data-node-label]').textContent=data.paths.get(id)+' '+title(node);node.querySelector('[data-node-level]').textContent=level+' 级';node.querySelector('[data-node-kind]').textContent=Number(field(node,'article_id').value)?'文章':'分组';
                node.querySelectorAll('[data-node-field]').forEach(function(input){input.name=prefix+'[nodes]['+i+']['+input.dataset.nodeField+']';});
                field(node,'title').required=!Number(field(node,'article_id').value)&&(data.children.get(id)||[]).length>0;
                if(document.activeElement!==field(node,'parent'))parentOptions(row,node,false,data);
                node.querySelector('[data-node-move=up]').disabled=position<=0;node.querySelector('[data-node-move=down]').disabled=position<0||position===siblings.length-1;
                node.querySelectorAll('[data-node-child],[data-node-add-article]').forEach(function(b){b.disabled=level>=3;});
            });
            row.querySelector('[data-series-count]').textContent=data.all.length+' 个节点 · '+used(row).size+' 篇';row.querySelector('[data-series-row-move=up]').disabled=index===0;row.querySelector('[data-series-row-move=down]').disabled=index===rows().length-1;
        });
        root.querySelector('[data-series-total]').textContent=rows().length+' / 50 个系列';root.querySelector('[data-series-add]').disabled=rows().length>=50;
    }
    function changed(){refresh();form.dispatchEvent(new Event('change',{bubbles:true}));}
    function clone(selector){return root.querySelector(selector).content.firstElementChild.cloneNode(true);}
    function createNode(row,parent,after){
        if(nodes(row).length>=1000){message(row,'每个系列最多 1000 个节点。');return null;}
        var node=clone('[data-series-node-template]'),id=key();node.dataset.nodeId=id;node.dataset.parent=parent||'';field(node,'id').value=id;field(node,'article_id').value='0';
        var container=row.querySelector('[data-series-nodes]');container.insertBefore(node,after||null);node.open=true;changed();return node;
    }
    function addPickedArticle(state,item){
        var row=state.row,selected=used(row),node=state.assign?state.node:null;if(node)selected.delete(Number(field(node,'article_id').value));
        if(selected.has(item.id)){message(row,'这篇文章已在此系列中。');return false;}if(selected.size>=500){message(row,'每个系列最多 500 篇文章。');return false;}
        if(!node)node=createNode(row,state.node?state.node.dataset.nodeId:'');if(!node)return false;
        field(node,'article_id').value=String(item.id);node.querySelector('[data-node-article-label]').textContent=item.title;node.querySelector('[data-node-state]').textContent='已关联，目录名留空时自动使用文章标题。';var link=node.querySelector('[data-node-edit]');link.hidden=false;link.href=root.dataset.editBase+item.id;node.open=true;changed();message(row,'已加入文章，保存后生效。');return true;
    }
    var dialog=document.createElement('dialog');dialog.className='nb-series-dialog';dialog.setAttribute('aria-label','搜索选择文章或标签');
    dialog.innerHTML='<div class="nb-series-dialog-head"><strong data-picker-title></strong><button type="button" data-picker-close aria-label="关闭选择器">关闭 ×</button></div><form method="dialog" data-picker-search><label><span class="nb-series-sr-only">搜索标题或编号</span><input type="search" data-picker-query placeholder="输入标题或文章编号" autocomplete="off"></label><button type="submit">搜索</button></form><p data-picker-status role="status" aria-live="polite"></p><div data-picker-results></div><div class="nb-series-picker-pages"><button type="button" data-picker-prev>上一页</button><span data-picker-page></span><button type="button" data-picker-next>下一页</button></div>';
    document.body.appendChild(dialog);
    var state=null,page=1,hasMore=false,opener=null,request=null,generation=0;
    var query=dialog.querySelector('[data-picker-query]'),results=dialog.querySelector('[data-picker-results]'),status=dialog.querySelector('[data-picker-status]');
    function updateAvailable(){
        if(!state)return;var ids=used(state.row),count=0;if(state.assign&&state.node)ids.delete(Number(state.node.querySelector('[data-node-field=article_id]').value));
        results.querySelectorAll('[data-picker-item]').forEach(function(button){var id=Number(button.dataset.pickerItem),chosen=(state.kind==='articles'||state.kind==='discover')&&ids.has(id);button.disabled=chosen;button.querySelector('small').textContent=chosen?'已加入':'选择';if(state.kind==='discover')button.hidden=chosen;if(!button.hidden)count++;});
        status.textContent=count?'可选 '+count+' 项'+(state.kind==='discover'?'（已加入的文章已隐藏）':''):'本页没有可选条目，可尝试搜索或翻页。';
    }
    async function search(){
        if(!state)return;if(request)request.abort();request=new AbortController();var current=++generation;
        var url=new URL(root.dataset.api,location.href);url.searchParams.set('act',state.kind);url.searchParams.set('q',query.value.trim());url.searchParams.set('page',String(page));url.searchParams.set('token',root.dataset.token);
        if(state.kind==='discover')url.searchParams.set('tag_id',state.row.querySelector('[data-series-field=tag_id]').value);
        results.replaceChildren();status.textContent='正在读取…';dialog.querySelector('[data-picker-prev]').disabled=true;dialog.querySelector('[data-picker-next]').disabled=true;dialog.setAttribute('aria-busy','true');
        try{
            var response=await fetch(url.href,{credentials:'same-origin',signal:request.signal,headers:{Accept:'application/json'}}),data=await response.json();
            if(current!==generation||!state)return;
            if(!response.ok||data.error)throw new Error(data.error||'读取失败，请重试。');
            if(!Array.isArray(data.items))throw new Error('返回资料格式不正确。');
            data.items.forEach(function(item){
                if(!Number.isSafeInteger(item.id)||item.id<=0||typeof item.title!=='string')return;
                if(state.kind==='hubs'&&rows().some(function(row){return row!==state.row&&Number(row.querySelector('[data-series-field=hub_id]').value)===item.id;}))return;
                var button=document.createElement('button');button.type='button';button.className='nb-series-picker-item';button.dataset.pickerItem=String(item.id);
                var title=document.createElement('strong');title.textContent=item.title;var meta=document.createElement('span');meta.textContent='#'+item.id+(item.date?' · '+item.date:'');var label=document.createElement('small');label.textContent='选择';button.append(title,meta,label);results.appendChild(button);
                button.addEventListener('click',function(){
                    if(!state)return;
                    if(state.kind==='articles'||state.kind==='discover'){if(addPickedArticle(state,item)){if(state.assign)dialog.close();else updateAvailable();}return;}
                    var row=state.row;
                    if(state.kind==='hubs'){row.querySelector('[data-series-field=hub_id]').value=String(item.id);row.querySelector('[data-hub-label]').textContent=item.title;row.querySelector('[data-hub-state]').textContent='已关联汇总'+(item.type===1?'页面':'文章')+' #'+item.id;}
                    else{row.querySelector('[data-series-field=tag_id]').value=String(item.id);row.querySelector('[data-tag-label]').textContent=item.title;}
                    changed();dialog.close();
                });
            });
            hasMore=!!data.has_more;dialog.querySelector('[data-picker-prev]').disabled=page<=1;dialog.querySelector('[data-picker-next]').disabled=!hasMore;dialog.querySelector('[data-picker-page]').textContent='第 '+page+' 页';updateAvailable();
        }catch(error){if(error.name!=='AbortError'&&current===generation)status.textContent=error.message||'读取失败，请重试。';}
        finally{if(current===generation)dialog.removeAttribute('aria-busy');}
    }
    function openPicker(button){
        var row=button.closest('[data-series-row]'),kind=button.dataset.seriesPick;
        if((kind==='articles'||kind==='discover')&&!Number(row.querySelector('[data-series-field=hub_id]').value)){message(row,'请先选择汇总文章。');return;}
        if(kind==='discover'&&!Number(row.querySelector('[data-series-field=tag_id]').value)){message(row,'请先选择用于发现文章的标签。');return;}
        var target=button.closest('[data-series-node]'),assign=button.hasAttribute('data-node-attach');
        if(target&&!assign&&(kind==='articles'||kind==='discover')&&info(row).depth.get(target.dataset.nodeId)>=3){message(row,'三级目录不能再添加子项。');return;}
        state={kind:kind,row:row,node:target,assign:assign};opener=button;page=1;query.value='';
        dialog.querySelector('[data-picker-title]').textContent={hubs:'选择系列汇总文章或页面',tags:'选择用于发现文章的标签',articles:'添加系列文章',discover:'发现未加入的标签文章'}[kind];
        if(typeof dialog.showModal!=='function'){message(row,'当前浏览器不支持选择器，请使用新版浏览器。');return;}
        dialog.showModal();query.focus();search();
    }
    dialog.querySelector('[data-picker-close]').addEventListener('click',function(){dialog.close();});
    dialog.addEventListener('close',function(){if(dialog.open)return;clearTimeout(timer);if(request)request.abort();generation++;state=null;if(opener&&opener.isConnected)opener.focus();});
    dialog.querySelector('[data-picker-search]').addEventListener('submit',function(event){event.preventDefault();page=1;search();});
    var timer;query.addEventListener('input',function(){clearTimeout(timer);timer=setTimeout(function(){page=1;search();},250);});
    dialog.querySelector('[data-picker-prev]').addEventListener('click',function(){if(page>1){page--;search();}});dialog.querySelector('[data-picker-next]').addEventListener('click',function(){if(hasMore){page++;search();}});

    root.addEventListener('input',function(event){if(event.target.matches('[data-node-field=title]'))refresh();});
    root.addEventListener('focusin',function(event){if(event.target.matches('[data-node-field=parent]'))parentOptions(event.target.closest('[data-series-row]'),event.target.closest('[data-series-node]'),true);});
    root.addEventListener('pointerdown',function(event){if(event.target.matches('[data-node-field=parent]'))parentOptions(event.target.closest('[data-series-row]'),event.target.closest('[data-series-node]'),true);});
    root.addEventListener('change',function(event){
        if(!event.target.matches('[data-node-field=parent]'))return;
        var node=event.target.closest('[data-series-node]'),row=node.closest('[data-series-row]'),data=info(row),parent=event.target.value,excluded=new Set(data.subtree(node).map(function(n){return n.dataset.nodeId;}));
        if(excluded.has(parent)||(parent&&(!data.map.has(parent)||data.depth.get(parent)+data.height(node)>3))){message(row,'不能移入自身或子目录，也不能超过三级。');field(node,'parent').value=node.dataset.parent||'';refresh();return;}
        var subtree=data.subtree(node);node.dataset.parent=parent;subtree.forEach(function(n){row.querySelector('[data-series-nodes]').appendChild(n);});changed();
    });
    root.addEventListener('click',function(event){
        var button=event.target.closest('button');if(!button)return;
        if(button.hasAttribute('data-series-add')){if(rows().length>=50)return;var fresh=clone('[data-series-template]');list.appendChild(fresh);fresh.open=true;changed();fresh.querySelector('[data-series-pick=hubs]').focus();return;}
        var row=button.closest('[data-series-row]');if(!row)return;var node=button.closest('[data-series-node]'),data=info(row);
        if(button.hasAttribute('data-series-pick')){openPicker(button);return;}
        if(button.hasAttribute('data-series-clear-tag')){row.querySelector('[data-series-field=tag_id]').value='0';row.querySelector('[data-tag-label]').textContent='未设置';}
        else if(button.hasAttribute('data-series-row-remove')){if(data.all.length&&!confirm('移除此系列配置？原文章不会删除，保存后生效。'))return;row.remove();root.querySelector('[data-series-add]').focus();}
        else if(button.hasAttribute('data-series-row-move')){var direction=button.dataset.seriesRowMove,sibling=direction==='up'?row.previousElementSibling:row.nextElementSibling;if(sibling){if(direction==='up')list.insertBefore(row,sibling);else list.insertBefore(sibling,row);}}
        else if(button.hasAttribute('data-node-root')){var added=createNode(row,'');if(added)field(added,'title').focus();return;}
        else if(button.hasAttribute('data-nodes-open')||button.hasAttribute('data-nodes-close')){data.all.forEach(function(n){n.open=button.hasAttribute('data-nodes-open');});return;}
        else if(!node)return;
        else if(button.hasAttribute('data-node-clear-article')){field(node,'article_id').value='0';node.querySelector('[data-node-article-label]').textContent='未关联文章（分组节点）';node.querySelector('[data-node-edit]').hidden=true;node.querySelector('[data-node-state]').textContent='分组节点需要填写目录名称。';}
        else if(button.hasAttribute('data-node-child')||button.hasAttribute('data-node-sibling')){var child=button.hasAttribute('data-node-child');if(child&&data.depth.get(node.dataset.nodeId)>=3){message(row,'最多三级目录。');return;}var subtree=data.subtree(node),after=subtree[subtree.length-1].nextElementSibling;var added=createNode(row,child?node.dataset.nodeId:node.dataset.parent,after);if(added)field(added,'title').focus();return;}
        else if(button.hasAttribute('data-node-remove')){var subtree=data.subtree(node);if((subtree.length>1||Number(field(node,'article_id').value))&&!confirm('移除此节点及其全部子项？原文章不会删除，保存后生效。'))return;subtree.forEach(function(n){n.remove();});}
        else if(button.hasAttribute('data-node-move')){var siblings=data.children.get(node.dataset.parent||'')||[],i=siblings.indexOf(node),target=siblings[i+(button.dataset.nodeMove==='up'?-1:1)];if(!target)return;var targetSub=data.subtree(target),reference=button.dataset.nodeMove==='up'?target:targetSub[targetSub.length-1].nextElementSibling,subtree=data.subtree(node);subtree.forEach(function(n){row.querySelector('[data-series-nodes]').insertBefore(n,reference);});}
        else return;
        changed();
    });
    form.addEventListener('submit',refresh);
    form.addEventListener('invalid',function(event){var row=event.target.closest('[data-series-row]');if(row)row.open=true;var node=event.target.closest('[data-series-node]');if(node)node.open=true;},true);
    refresh();
})();
