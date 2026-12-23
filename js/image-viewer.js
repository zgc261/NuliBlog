(function(){
    'use strict';
    function captionText(value){
        var text=(value||'').trim();
        return /^null$/i.test(text)?'':text;
    }
    function source(img){return img.getAttribute('data-src')||img.getAttribute('data-original')||img.currentSrc||img.getAttribute('src')||'';}
    function url(value){try{var parsed=new URL(value,location.href);return /^https?:$/.test(parsed.protocol)||/^data:image\/(?:png|jpeg|gif|webp|avif);base64,/i.test(value)?parsed.href:'';}catch(ignore){return '';}}
    function description(img){var figure=img.closest('figure'),caption=figure&&figure.querySelector('figcaption');if(caption){var text=captionText(caption.textContent);if(text)return text;caption.hidden=true;}return [img.title,img.alt].map(captionText).find(function(text){return text&&!/\.(?:jpe?g|png|webp|gif|avif)(?:[?#].*)?$/i.test(text);})||'';}
    function name(img){if(/\.(?:jpe?g|png|webp|gif|avif)$/i.test(img.title||''))return img.title;if(img.alt)return img.alt;try{return decodeURIComponent(new URL(source(img),location.href).pathname.split('/').pop())||'图片';}catch(ignore){return '图片';}}
    function showCaption(img, text){
        var frame=img.parentElement, caption;
        if(frame.classList.contains('nb-inline-photo')){
            caption=frame.querySelector('.nb-inline-photo-caption');
            if(caption.textContent!==text)caption.textContent=text;
            caption.hidden=!text;
        }else if(text){
            frame=document.createElement('span');
            frame.className='nb-inline-photo';
            caption=document.createElement('span');
            caption.className='nb-inline-photo-caption';
            caption.textContent=text;
            img.before(frame);
            frame.append(img,caption);
        }
    }
    function init(){
        if(window.NuliBlogImageViewerReady)return;window.NuliBlogImageViewerReady=true;
        var roots=new WeakMap(),managed=new WeakMap(),serial=0;
        function decorate(){
            document.querySelectorAll('.artshow .words img,.showcase-page-content img').forEach(function(img){
                if(img.closest('[data-special-kind],.nb-article-gallery,pre,code,svg,.emoji,.fa-emoji,.katex,.mermaid,button,.showcase-avatar,.meta-author,.msg,#divCommentPost')||/(?:^|\s)(?:emoji|avatar|icon)(?:\s|$)/i.test(img.className||''))return;
                if(Number(img.getAttribute('width'))>0&&Number(img.getAttribute('width'))<=32&&Number(img.getAttribute('height'))>0&&Number(img.getAttribute('height'))<=32)return;
                var target=url(source(img));if(!target)return;var link=img.closest('a'),own=managed.get(img);
                if(link&&link.hasAttribute('data-gallery-open')&&link!==own)return;
                var caption=description(img);
                showCaption(img,caption);
                if(link&&link!==own&&url(link.getAttribute('href'))!==target&&!/\.(?:jpe?g|png|webp|gif|avif)(?:[?#].*)?$/i.test(link.getAttribute('href')||''))return;
                if(!link){link=document.createElement('a');var frame=img.closest(".nb-inline-photo")||img;frame.before(link);link.appendChild(frame);managed.set(img,link);}else if(!own)managed.set(img,link);
                if(!own&&link.getAttribute('href')&&url(link.getAttribute('href'))!==target){link.dataset.fullImage=link.getAttribute('href');}
                link.href=link.dataset.fullImage?url(link.dataset.fullImage):target;link.dataset.galleryOpen='';link.classList.add('nb-image-open');
                var root=img.closest('.words')||img.closest('.showcase-page-content');if(!roots.has(root))roots.set(root,'nb-body-images-'+(++serial));link.dataset.galleryGroup=roots.get(root);link.dataset.title=name(img);link.dataset.caption=caption;link.setAttribute('aria-label','放大查看：'+link.dataset.title);
            });
        }
        decorate();var timer;if(window.MutationObserver)new MutationObserver(function(){clearTimeout(timer);timer=setTimeout(decorate,60);}).observe(document.body,{childList:true,subtree:true,attributes:true,attributeFilter:['src','srcset','data-src','data-original','title','alt']});
        var dialog=document.createElement('dialog');if(typeof dialog.showModal!=='function')return;
        dialog.className='showcase-lightbox';dialog.setAttribute('aria-label','图片查看器');
        dialog.innerHTML='<div class="showcase-lightbox-bar"><h2 class="showcase-lightbox-title"></h2><div class="showcase-lightbox-actions"><button type="button" data-lightbox-zoom aria-pressed="false">100% 原图</button><button type="button" data-lightbox-fullscreen aria-pressed="false">全屏</button><button type="button" data-lightbox-close aria-label="关闭图片查看器">关闭 ×</button></div></div><div class="showcase-lightbox-stage" tabindex="0" aria-label="图片区域：原图模式下可拖动，双击切换显示比例"><img alt="" draggable="false"><span class="showcase-lightbox-error" hidden>图片暂时无法加载，请稍后重试。</span></div><div class="showcase-lightbox-footer"><p class="showcase-lightbox-caption"></p><div class="showcase-lightbox-controls"><button type="button" data-lightbox-prev aria-label="上一张图片">‹</button><span class="showcase-lightbox-counter" role="status" aria-live="polite"></span><button type="button" data-lightbox-next aria-label="下一张图片">›</button></div></div>';
        document.body.appendChild(dialog);
        var stage=dialog.querySelector('.showcase-lightbox-stage'),photo=dialog.querySelector('img'),error=dialog.querySelector('.showcase-lightbox-error'),zoomButton=dialog.querySelector('[data-lightbox-zoom]'),fullButton=dialog.querySelector('[data-lightbox-fullscreen]');
        var active=[],index=0,opener=null,actual=false,loaded=false,pan={x:0,y:0},bounds={x:0,y:0},drag=null,suppressClick=0,oldOverflow='',neighbors=[];
        function transform(){pan.x=Math.max(-bounds.x,Math.min(bounds.x,pan.x));pan.y=Math.max(-bounds.y,Math.min(bounds.y,pan.y));photo.style.transform='translate(-50%,-50%) translate('+pan.x+'px,'+pan.y+'px)';}
        function resize(){
            if(!dialog.open||!loaded||!photo.naturalWidth)return;
            var width=stage.clientWidth,height=stage.clientHeight;if(!width||!height)return;
            var scale=actual?1:Math.min(1,width/photo.naturalWidth,height/photo.naturalHeight),w=photo.naturalWidth*scale,h=photo.naturalHeight*scale;
            photo.style.width=w+'px';photo.style.height=h+'px';bounds.x=Math.max(0,(w-width)/2);bounds.y=Math.max(0,(h-height)/2);transform();
            stage.classList.toggle('can-pan',actual&&(bounds.x>0||bounds.y>0));dialog.dataset.imageScale=actual?'actual':'fit';zoomButton.textContent=actual?'适应窗口':'100% 原图';zoomButton.setAttribute('aria-pressed',String(actual));
        }
        function zoom(value){actual=value;pan.x=pan.y=0;drag=null;stage.classList.remove('is-dragging');resize();}
        function fullState(){var full=document.fullscreenElement===dialog||dialog.classList.contains('is-window-fullscreen');fullButton.textContent=full?'退出全屏':'全屏';fullButton.setAttribute('aria-pressed',String(full));requestAnimationFrame(resize);}
        fullButton.addEventListener('click',async function(){if(document.fullscreenElement===dialog){try{await document.exitFullscreen();}catch(ignore){}}else if(dialog.classList.contains('is-window-fullscreen'))dialog.classList.remove('is-window-fullscreen');else{try{if(!dialog.requestFullscreen)throw Error('unsupported');await dialog.requestFullscreen();}catch(ignore){dialog.classList.add('is-window-fullscreen');}}fullState();});
        document.addEventListener('fullscreenchange',fullState);
        dialog.addEventListener('cancel',function(event){if(document.fullscreenElement===dialog){event.preventDefault();document.exitFullscreen().catch(function(){});}else if(dialog.classList.contains('is-window-fullscreen')){event.preventDefault();dialog.classList.remove('is-window-fullscreen');fullState();}});
        function show(next){
            index=(next+active.length)%active.length;var link=active[index];loaded=false;actual=false;pan.x=pan.y=0;bounds.x=bounds.y=0;drag=null;stage.classList.remove('can-pan','is-dragging');zoomButton.textContent='100% 原图';zoomButton.setAttribute('aria-pressed','false');dialog.dataset.imageScale='fit';photo.hidden=true;error.hidden=true;
            dialog.querySelector('.showcase-lightbox-title').textContent=link.dataset.title||'图片';dialog.querySelector('.showcase-lightbox-caption').textContent=link.dataset.caption||'';dialog.querySelector('.showcase-lightbox-counter').textContent=(index+1)+' / '+active.length;
            dialog.querySelector('[data-lightbox-prev]').hidden=active.length<2;dialog.querySelector('[data-lightbox-next]').hidden=active.length<2;photo.alt=link.dataset.title||'图片';photo.src=link.href;
            neighbors=[];if(active.length>1)[(index+1)%active.length,(index+active.length-1)%active.length].filter(function(n,i,a){return a.indexOf(n)===i&&n!==index;}).forEach(function(n){var img=new Image();img.src=active[n].href;neighbors.push(img);});
        }
        photo.addEventListener('load',function(){loaded=true;photo.hidden=false;error.hidden=true;resize();});photo.addEventListener('error',function(){loaded=false;photo.hidden=true;error.hidden=false;});
        document.addEventListener('click',function(event){
            var clicked=event.target.closest('[data-gallery-open]');if(!clicked||event.button||event.ctrlKey||event.metaKey||event.shiftKey||event.altKey)return;
            var root=clicked.closest('.nb-article-gallery')||clicked.closest('.words')||clicked.closest('[data-showcase]');if(!root)return;
            var card=clicked.closest('[data-showcase-card]'),link=clicked.hasAttribute('data-gallery-copy')&&card?card.querySelector('[data-gallery-open]:not([data-gallery-copy])'):clicked;if(!link||!url(link.href))return;
            var group=link.dataset.galleryGroup||'';active=Array.from(root.querySelectorAll('[data-gallery-open]')).filter(function(item){var itemCard=item.closest('[data-showcase-card]');return !item.hasAttribute('data-gallery-copy')&&(!itemCard||!itemCard.hidden)&&(!group||item.dataset.galleryGroup===group)&&!!url(item.href);});
            var selected=active.indexOf(link);if(selected<0)return;event.preventDefault();opener=clicked;if(!dialog.open){oldOverflow=document.body.style.overflow;document.body.style.overflow='hidden';dialog.showModal();}show(selected);
        });
        zoomButton.addEventListener('click',function(){zoom(!actual);});stage.addEventListener('dblclick',function(event){if(event.target===photo){event.preventDefault();zoom(!actual);}});
        stage.addEventListener('pointerdown',function(event){if(!actual||!loaded||(!bounds.x&&!bounds.y)||event.button!==0||!event.isPrimary)return;event.preventDefault();drag={id:event.pointerId,x:event.clientX,y:event.clientY,panX:pan.x,panY:pan.y};stage.setPointerCapture(event.pointerId);stage.classList.add('is-dragging');});
        stage.addEventListener('pointermove',function(event){if(!drag||event.pointerId!==drag.id)return;pan.x=drag.panX+event.clientX-drag.x;pan.y=drag.panY+event.clientY-drag.y;if(Math.abs(event.clientX-drag.x)+Math.abs(event.clientY-drag.y)>4)suppressClick=performance.now()+300;transform();});
        function endDrag(event){if(drag&&event.pointerId===drag.id){drag=null;stage.classList.remove('is-dragging');if(stage.hasPointerCapture(event.pointerId))stage.releasePointerCapture(event.pointerId);}}
        stage.addEventListener('pointerup',endDrag);stage.addEventListener('pointercancel',endDrag);stage.addEventListener('lostpointercapture',function(){drag=null;stage.classList.remove('is-dragging');});
        stage.addEventListener('wheel',function(event){if(!actual||(!bounds.x&&!bounds.y))return;event.preventDefault();pan.x-=event.deltaX;pan.y-=event.deltaY;transform();},{passive:false});
        dialog.querySelector('[data-lightbox-close]').addEventListener('click',function(){dialog.close();});dialog.querySelector('[data-lightbox-prev]').addEventListener('click',function(){show(index-1);});dialog.querySelector('[data-lightbox-next]').addEventListener('click',function(){show(index+1);});
        dialog.addEventListener('keydown',function(event){if(event.key==='Escape'){event.preventDefault();event.stopPropagation();if(document.fullscreenElement===dialog)document.exitFullscreen().catch(function(){});else if(dialog.classList.contains('is-window-fullscreen')){dialog.classList.remove('is-window-fullscreen');fullState();}else dialog.close();return;}if(event.key==='ArrowLeft'||event.key==='ArrowRight'){event.preventDefault();if(event.shiftKey&&actual){pan.x+=event.key==='ArrowLeft'?40:-40;transform();}else show(index+(event.key==='ArrowLeft'?-1:1));}else if(event.shiftKey&&actual&&(event.key==='ArrowUp'||event.key==='ArrowDown')){event.preventDefault();pan.y+=event.key==='ArrowUp'?40:-40;transform();}else if(event.key==='1'){event.preventDefault();zoom(true);}else if(event.key==='0'){event.preventDefault();zoom(false);}});
        dialog.addEventListener('keyup',function(event){if(event.key==='Escape'){event.preventDefault();event.stopPropagation();}});
        stage.addEventListener('click',function(event){if(event.target===stage&&performance.now()>suppressClick)dialog.close();});
        dialog.addEventListener('close',function(){if(dialog.open)return;if(document.fullscreenElement===dialog)document.exitFullscreen().catch(function(){});dialog.classList.remove('is-window-fullscreen');fullState();loaded=false;drag=null;photo.removeAttribute('src');neighbors=[];document.body.style.overflow=oldOverflow;if(opener&&opener.isConnected)opener.focus({preventScroll:true});});
        window.addEventListener('resize',resize);if(window.ResizeObserver)new ResizeObserver(resize).observe(stage);
    }
    if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
