(function(){
    'use strict';
    function captionText(value){
        var text=(value||'').trim();
        return /^null$/i.test(text)?'':text;
    }
    if(window.NuliBlogGallery)return;
    var serial=0,ready=new WeakSet();
    function escape(text){return text.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');}
    function options(text){
        var out={layout:'grid',columns:3,main:1,direction:'vertical'},seen={};
        var parts=text.trim()?text.trim().split(/\s+/):[];
        for(var i=0;i<parts.length;i++){
            var pair=/^(layout|columns|main|direction)=([a-z0-9]+)$/.exec(parts[i]);
            if(!pair||seen[pair[1]])return null;seen[pair[1]]=true;
            if(pair[1]==='layout'){if(['single','grid','feature','justified'].indexOf(pair[2])<0)return null;out.layout=pair[2];}
            else if(pair[1]==='direction'){if(['vertical','horizontal'].indexOf(pair[2])<0)return null;out.direction=pair[2];}
            else if(pair[1]==='columns'){if(!/^[234]$/.test(pair[2]))return null;out.columns=Number(pair[2]);}
            else{if(!/^[12]$/.test(pair[2]))return null;out.main=Number(pair[2]);}
        }
        if(out.direction==='horizontal'&&(out.layout!=='feature'||out.main!==1||out.columns>3))return null;
        return out;
    }
    function imagesOnly(source){
        var parser=window.marked||(window.editormd&&window.editormd.$marked);
        if(!parser||typeof parser.lexer!=='function')return false;
        var count=0,tokens=parser.lexer(source);
        return tokens.length>0&&tokens.every(function(token){
            if(token.type==='space')return true;
            if(token.type!=='paragraph')return false;
            return token.tokens.every(function(item){if(item.type==='image'){count++;return true;}return (item.type==='text'&&!item.raw.trim())||item.type==='br';});
        })&&count>0;
    }
    function literal(source){var runs=source.match(/`+/g)||[],size=Math.max.apply(null,[3].concat(runs.map(function(run){return run.length+1;}))),fence='`'.repeat(size);return fence+'text\n'+source+'\n'+fence+'\n';}
    function warning(message){return '<p class="nb-gallery-warning" role="note">图库提示：'+message+'</p>\n\n';}
    function markdown(source){
        var lines=String(source).split('\n'),out=[],fence=null;
        for(var i=0;i<lines.length;i++){
            var line=lines[i],code=/^ {0,3}(`{3,}|~{3,})/.exec(line);
            if(fence){out.push(line);if(new RegExp('^ {0,3}'+fence.char+'{'+fence.size+',}[ \\t]*\\r?$').test(line))fence=null;continue;}
            if(code){fence={char:code[1][0],size:code[1].length};out.push(line);continue;}
            var start=/^:::gallery(?:[ \t]+(.*?))?[ \t]*\r?$/.exec(line);
            if(!start){out.push(line);continue;}
            var end=i+1;while(end<lines.length&&!/^:::[ \t]*\r?$/.test(lines[end]))end++;
            if(end===lines.length){out.push(warning('缺少单独一行的结束标记 :::，本段保持原样。'),line);continue;}
            var config=options(start[1]||''),body=lines.slice(i+1,end).join('\n');
            if(!config||!imagesOnly(body)){
                out.push(warning(!config?'布局参数不正确；layout 可用 single、grid、feature、justified，columns 可用 2、3、4，main 可用 1、2；direction 可用 vertical 或 horizontal（左右布局仅支持一张主图配两或三张细节图）。':'区块内只支持 Markdown 图片及空行，请将说明文字放在图片标题中。')+literal(lines.slice(i,end+1).join('\n')));i=end;continue;
            }
            out.push('<!--nb-gallery layout='+config.layout+' columns='+config.columns+' main='+config.main+' direction='+config.direction+'-->\n'+body+'\n<!--/nb-gallery-->');i=end;
        }
        return out.join('\n');
    }
    var grids=new Map(),resizeObserver=null,layoutFrame=0;
    function ratio(img){var w=img.naturalWidth||Number(img.getAttribute('width')),h=img.naturalHeight||Number(img.getAttribute('height'));return w>0&&h>0&&Number.isFinite(w/h)?w/h:4/3;}
    // Pick complete rows near a comfortable viewing height. Every row fills its container.
    function partition(ratios,width){
        var n=ratios.length,max=width<480?2:4,target=Math.min(240,Math.max(120,width/3.2)),cost=Array(n+1).fill(Infinity),previous=Array(n+1);cost[0]=0;
        for(var end=1;end<=n;end++){var sum=0;for(var count=1;count<=Math.min(max,end);count++){sum+=ratios[end-count];var available=width-10*(count-1);if(available<=0)continue;var height=available/sum,score=cost[end-count]+Math.pow((height-target)/target,2);if(score<cost[end]){cost[end]=score;previous[end]=count;}}}
        var rows=[];for(var i=n;i>0;){var count=previous[i]||1;rows.unshift(count);i-=count;}return rows;
    }
    var horizontalCache=new WeakMap();
    function sideGeometry(width,mainRatio,detailRatios){
        var sum=detailRatios.reduce(function(total,r){return total+1/r;},0),extra=12*(detailRatios.length-1);
        var right=(width-14-mainRatio*extra)/(1+mainRatio*sum),left=width-14-right;
        if(!detailRatios.length||right<64||left<100)return null;
        return {left:left+2,right:right+2,height:left/mainRatio+2,rows:detailRatios.map(function(r){return right/r+2;})};
    }
    function horizontalLayout(gallery){
        var main=gallery.querySelector('.nb-gallery-main'),details=gallery.querySelector('.nb-gallery-grid');if(!main)return false;
        var mainFigures=Array.from(main.querySelectorAll('figure')),detailFigures=details?Array.from(details.querySelectorAll('figure')):[],width=gallery.getBoundingClientRect().width;
        var mainRatio=ratio(mainFigures[0].querySelector('img')),detailRatios=detailFigures.map(function(f){return ratio(f.querySelector('img'));});
        var key=width.toFixed(2)+'|'+(innerWidth>600)+'|'+mainRatio+'|'+detailRatios.join(','),prior=horizontalCache.get(gallery);if(prior&&prior.key===key)return prior.active;
        var geometry=innerWidth>600&&width>=480?sideGeometry(width,mainRatio,detailRatios):null,active=!!geometry;horizontalCache.set(gallery,{key:key,active:active});grids.set(main,'');if(details)grids.set(details,'');
        gallery.classList.toggle('nb-horizontal-fit',active);gallery.classList.toggle('nb-horizontal-stack',!active);
        if(active){
            [main,details].forEach(function(container){var figures=Array.from(container.querySelectorAll('figure'));figures.forEach(function(f){f.style.removeProperty('flex');});if(container.querySelector('.nb-fixed-row'))container.replaceChildren.apply(container,figures);});
            gallery.style.gridTemplateColumns=geometry.left+'px '+geometry.right+'px';gallery.style.setProperty('--nb-side-height',geometry.height+'px');details.style.gridTemplateRows=geometry.rows.map(function(h){return h+'px';}).join(' ');
        }else{gallery.style.removeProperty('grid-template-columns');gallery.style.removeProperty('--nb-side-height');if(details)details.style.removeProperty('grid-template-rows');}
        return active;
    }
    function arrange(grid){
        if(!grid.isConnected)return;var gallery=grid.closest('.nb-article-gallery'),fixed=gallery.dataset.nbLayout==='feature';if(fixed&&gallery.dataset.nbDirection==='horizontal'&&horizontalLayout(gallery))return;
        var figures=Array.from(grid.querySelectorAll('figure')),width=grid.getBoundingClientRect().width;if(!figures.length||width<1)return;
        var count=grid.classList.contains('nb-gallery-main')?Number(gallery.dataset.nbMain||1):Number(gallery.dataset.nbColumns||3);count=Math.max(1,Math.min(4,Math.floor(count)||1));if(innerWidth<=600&&count===4)count=2;
        var ratios=figures.map(function(figure){return ratio(figure.querySelector('img'));}),signature=(fixed?'fixed'+count:'justified')+'|'+width.toFixed(2)+'|'+ratios.join(',');if(grids.get(grid)===signature)return;grids.set(grid,signature);
        var frame=gallery.dataset.nbLayout==='grid'?0:2; var sizes=[];if(fixed||!frame){for(var n=figures.length;n>0;n-=count)sizes.push(Math.min(count,n));}else sizes=partition(ratios,width);
        var fragment=document.createDocumentFragment(),index=0;
        sizes.forEach(function(count){var row=document.createElement('div');row.className='nb-justified-row'+(fixed?' nb-fixed-row':'');var sum=ratios.slice(index,index+count).reduce(function(a,b){return a+b;},0);
            // Reserve each frame's two border pixels before distributing the image widths.
            row.style.height=(Math.max(1,width-10*(count-1)-frame*count)/sum+frame)+'px';
            // A grow total above one also fills single-image rows with portrait photos.
            for(var i=0;i<count;i++){var figure=figures[index];figure.style.flex=(ratios[index]/sum*100)+' 1 '+frame+'px';row.appendChild(figure);index++;}fragment.appendChild(row);
        });grid.replaceChildren(fragment);
    }
    function scheduleLayouts(){if(layoutFrame)return;layoutFrame=requestAnimationFrame(function(){layoutFrame=0;grids.forEach(function(value,grid){if(!grid.isConnected){if(resizeObserver){resizeObserver.unobserve(grid);var owner=grid.closest('.nb-article-gallery');if(owner&&!owner.isConnected)resizeObserver.unobserve(owner);}grids.delete(grid);}else arrange(grid);});});}
    function justified(grid){grids.set(grid,'');if(window.ResizeObserver){if(!resizeObserver)resizeObserver=new ResizeObserver(scheduleLayouts);resizeObserver.observe(grid);resizeObserver.observe(grid.closest('.nb-article-gallery'));}grid.querySelectorAll('img').forEach(function(img){img.addEventListener('load',scheduleLayouts);img.addEventListener('error',scheduleLayouts);});arrange(grid);}
    function enhance(scope){
        scope.querySelectorAll('.nb-article-gallery').forEach(function(gallery){
            if(ready.has(gallery)||gallery.closest('pre,code'))return;
            var images=Array.from(gallery.querySelectorAll('img')).filter(function(img){return img.closest('.nb-article-gallery')===gallery;});
            if(!images.length)return;ready.add(gallery);
            var group='nb-article-gallery-'+(++serial),main=document.createElement('div'),grid=document.createElement('div');main.className='nb-gallery-main';grid.className='nb-gallery-grid';
            images.forEach(function(img,index){
                var figure=document.createElement('figure'),oldFigure=img.closest('figure'),oldCaption=oldFigure&&oldFigure.querySelector('figcaption');
                var caption=captionText(oldCaption&&oldCaption.textContent)||captionText(img.title)||captionText(img.alt),link=document.createElement('a');
                var original=img.closest('a'),url=original?original.getAttribute('href'):(img.getAttribute('data-src')||img.getAttribute('data-original')||img.getAttribute('src'));
                try{var parsed=new URL(url,location.href);if(!/^https?:$/.test(parsed.protocol))throw new Error('unsupported');link.href=parsed.href;link.dataset.galleryOpen='';link.dataset.galleryGroup=group;link.dataset.title=img.alt||'图片';link.dataset.caption=caption;link.setAttribute('aria-label','放大查看：'+(img.alt||'图片'));}catch(ignore){link.removeAttribute('href');}
                img.dataset.photoReady='1';img.decoding='async';link.appendChild(img);figure.appendChild(link);
                if(caption){var text=document.createElement('figcaption');text.textContent=caption;figure.appendChild(text);}
                if(gallery.dataset.nbLayout==='feature'&&index<Number(gallery.dataset.nbMain||1))main.appendChild(figure);else grid.appendChild(figure);
            });
            gallery.style.setProperty('--nb-detail-count',String(Math.max(1,grid.children.length)));gallery.classList.toggle('nb-gallery-no-details',!grid.children.length);
            gallery.replaceChildren();if(main.children.length)gallery.appendChild(main);if(grid.children.length)gallery.appendChild(grid);if(gallery.dataset.nbLayout==='justified'||(gallery.dataset.nbLayout==='grid'&&gallery.dataset.nbColumns==='3'))justified(grid);else if(gallery.dataset.nbLayout==='feature'){if(main.children.length)justified(main);if(grid.children.length)justified(grid);}
        });
    }
    // Only our fixed gallery wrappers bypass Editor.md's optional raw-HTML escaping.
    // Each Markdown render owns its state; normal HTML and fenced examples are unchanged.
    window.NuliBlogGalleryRenderer=function(renderer){
        var html=renderer.html,image=renderer.image,depth=0;
        renderer.html=function(raw){var tag=raw.trim();
            var marker=/^<!--nb-gallery layout=(single|grid|feature|justified) columns=([234]) main=([12])(?: direction=(vertical|horizontal))?-->$/.exec(tag);
            if(marker){depth++;return '<div class="nb-article-gallery" data-nb-layout="'+marker[1]+'" data-nb-columns="'+marker[2]+'" data-nb-main="'+marker[3]+'" data-nb-direction="'+(marker[4]||'vertical')+'">\n';}
            if(depth&&tag==='<!--/nb-gallery-->'){depth--;return '</div>\n';}
            if(/^<p class="nb-gallery-warning" role="note">[^<>]*<\/p>$/.test(tag))return raw;
            return html.call(this,raw);
        };
        renderer.image=function(href,title,text){if(!depth)return image.call(this,href,title,text);return '<img src="'+escape(href||'')+'" alt="'+escape(text||'')+'"'+(title?' title="'+escape(title)+'"':'')+'>';};
        return renderer;
    };
    window.NuliBlogGallery={markdown:markdown,imagesOnly:imagesOnly,options:options,enhance:enhance,partition:partition,sideGeometry:sideGeometry};
    function init(){enhance(document);window.addEventListener('resize',scheduleLayouts);var timer;if(window.MutationObserver)new MutationObserver(function(changes){if(!changes.some(function(c){return c.addedNodes.length;}))return;clearTimeout(timer);timer=setTimeout(function(){enhance(document);scheduleLayouts();},30);}).observe(document.body,{childList:true,subtree:true});}
    if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
