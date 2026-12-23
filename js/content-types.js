(function () {
    'use strict';
    function captionText(value){
        var text=(value||'').trim();
        return /^null$/i.test(text)?'':text;
    }
    function init() {
        var root=document.querySelector('[data-special-kind]');
        if(!root)return;
        var words=root.querySelector('.words'),isPhoto=root.dataset.specialKind==='photo',tools=root.querySelector('[data-photo-layout-default]');
        var mode=tools?tools.dataset.photoLayoutDefault:'single';
        function imageOnly(node){return /^(P|FIGURE)$/.test(node.tagName)&&node.querySelector('img')&&!node.querySelector('iframe,video,pre,code')&&!Array.from(node.childNodes).some(function(child){return child.nodeType===3&&child.textContent.trim();})&&(node.tagName==='FIGURE'||!node.textContent.trim());}
        function arrange(){
            if(!isPhoto)return;
            root.dataset.photoLayout=mode;
            words.querySelectorAll('.photo-frame').forEach(function(figure){var caption=figure.querySelector('figcaption'),img=figure.querySelector('img');if(!caption||!img)return;if(mode==='caption'&&innerWidth>600&&img.getBoundingClientRect().height>0)caption.style.maxHeight=img.getBoundingClientRect().height+'px';else caption.style.removeProperty('max-height');});
            words.querySelectorAll('.special-image-grid').forEach(function(grid){
                var photos=Array.from(grid.children);photos.forEach(function(item){item.style.removeProperty('width');item.style.removeProperty('flex-grow');});
                if(mode!=='justified')return;
                var available=grid.clientWidth,row=[],ratio=0,target=Math.min(220,available/2),gap=10;
                function flush(last){if(!row.length)return;var height=Math.min(target,(available-gap*(row.length-1))/ratio);if(!last)height=(available-gap*(row.length-1))/ratio;row.forEach(function(item){item.node.style.width=Math.max(1,height*item.ratio)+'px';});row=[];ratio=0;}
                photos.forEach(function(node){var img=node.querySelector('img');if(!img)return;var r=img.naturalWidth&&img.naturalHeight?img.naturalWidth/img.naturalHeight:1.5;r=Math.max(.1,Math.min(10,r));row.push({node:node,ratio:r});ratio+=r;if(ratio*target+gap*(row.length-1)>=available)flush(false);});flush(true);
            });
        }
        if(tools){tools.querySelectorAll('[data-photo-layout]').forEach(function(button){button.addEventListener('click',function(){mode=button.dataset.photoLayout;tools.querySelectorAll('button').forEach(function(b){b.setAttribute('aria-pressed',String(b===button));});arrange();});});}
        function decorate(){
            if(isPhoto)words.querySelectorAll('p').forEach(function(p){if(!p.closest('.nb-article-gallery')&&p.querySelector('img')&&!p.textContent.trim()&&!p.querySelector(':not(a):not(img):not(br)')){var nodes=Array.from(p.childNodes).filter(function(n){return n.nodeType===1&&n.tagName!=='BR';});p.replaceWith.apply(p,nodes);}});

            words.querySelectorAll('img').forEach(function(img){
                if(img.dataset.photoReady||img.closest('pre,code,svg,.emoji,.nb-article-gallery'))return;
                var url;try{url=new URL(img.getAttribute('data-src')||img.getAttribute('data-original')||img.currentSrc||img.src,location.href);}catch(ignore){return;}if(!/^https?:$/.test(url.protocol))return;
                var link=img.closest('a');if(link&&link.href!==url.href)return;
                if(!link){link=document.createElement('a');link.href=url.href;img.before(link);link.appendChild(img);}
                var figure=img.closest('figure'),existing=figure&&figure.querySelector('figcaption'),caption=captionText(existing&&existing.textContent)||([img.title,img.alt].map(captionText).find(function(text){return text&&!/\.(?:jpe?g|png|webp|gif|avif)(?:[?#].*)?$/i.test(text);})||'');
                link.setAttribute('data-gallery-open','');link.dataset.title=(/\.(?:jpe?g|png|webp|gif|avif)$/i.test(img.title||'')?img.title:img.alt)||document.querySelector('.special-post-heading h1').textContent;link.dataset.caption=caption;link.setAttribute('aria-label','放大查看：'+link.dataset.title);
                if(isPhoto){
                    if(!figure){figure=document.createElement('figure');figure.className='photo-frame';link.before(figure);figure.appendChild(link);}
                    figure.classList.add('photo-frame');figure.classList.toggle('has-photo-caption',!!caption);
                    if(existing&&!captionText(existing.textContent)){existing.textContent=caption;existing.hidden=!caption;}
                    if(!existing&&caption){var c=document.createElement('figcaption');c.textContent=caption;figure.appendChild(c);}
                    // Lift only image-only wrappers; leave inline images and surrounding text in place.
                    var p=figure.parentElement;if(p.tagName==='P'&&!p.textContent.trim()&&p.children.length===1)p.replaceWith(figure);
                    img.addEventListener('load',arrange);
                }
                img.dataset.photoReady='1';img.addEventListener('error',function(){link.setAttribute('data-image-error','');});
            });
            var containers=[words].concat(Array.from(words.querySelectorAll('.markdown-body,.editormd-html-preview,.editormd-preview-container,#xiurr_editormd_markdown')));
            containers.filter(function(n,i){return containers.indexOf(n)===i;}).forEach(function(container){
                var run=[];
                function group(){if(run.length&&(isPhoto||run.length>1)){var grid=document.createElement('div');grid.className='special-image-grid';container.insertBefore(grid,run[0]);run.forEach(function(node){grid.appendChild(node);});}run=[];}
                Array.from(container.children).forEach(function(node){if(imageOnly(node))run.push(node);else group();});group();
            });arrange();
        }
        decorate();var timer;
        if(window.MutationObserver)new MutationObserver(function(){clearTimeout(timer);timer=setTimeout(decorate,80);}).observe(words,{childList:true,subtree:true});
        if(window.ResizeObserver)new ResizeObserver(function(){if(mode==='caption')arrange();}).observe(words);
        var resizing;window.addEventListener('resize',function(){clearTimeout(resizing);resizing=setTimeout(arrange,100);});
    }
    if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
