(function(){
    'use strict';
    function init(){
        var nav=document.querySelector('body>header [data-nav-overflow]'),header=nav&&nav.closest('header'),list=nav&&nav.querySelector('ul');if(!list)return;
        var items=Array.from(list.children).filter(function(n){return n.tagName==='LI'&&!n.classList.contains('bg');});if(!items.length)return;
        var desktop=window.matchMedia('(min-width:1101px)'),footer=document.querySelector('body>footer'),box=header.querySelector('.box'),priorities=[];
        function address(value){try{return new URL(value,location.href).href;}catch(ignore){return '';}}
        try{priorities=JSON.parse(nav.dataset.navPriority||'[]').map(address);}catch(ignore){}
        var home=address(nav.dataset.navHome||'/');
        items.forEach(function(item){item.querySelectorAll('a[href]').forEach(function(a){try{var target=new URL(a.href,location.href);if(target.origin===location.origin&&(target.pathname.replace(/\/$/,'')||'/')===(location.pathname.replace(/\/$/,'')||'/')&&target.search===location.search){a.setAttribute('aria-current','page');a.parentElement.classList.add('active');}}catch(ignore){}});});
        function priority(node){var a=node.querySelector('a[href]');return !!a&&(address(a.getAttribute('href'))===home||priorities.indexOf(address(a.getAttribute('href')))>=0);}
        var more=document.createElement('li');more.className='nb-nav-more-item';more.hidden=true;
        var button=document.createElement('button');button.type='button';button.className='nb-nav-more-button';button.setAttribute('aria-expanded','false');button.setAttribute('aria-controls','nb-nav-more-panel');button.setAttribute('aria-label','更多导航');button.title='更多导航';button.innerHTML='<svg class="nav-icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="1.7"/><circle cx="12" cy="12" r="1.7"/><circle cx="19" cy="12" r="1.7"/></svg><span class="nav-label">更多</span>';more.appendChild(button);list.appendChild(more);
        var panel=document.createElement('nav');panel.id='nb-nav-more-panel';panel.className='nb-nav-more-panel';panel.setAttribute('aria-label','更多导航');panel.hidden=true;panel.innerHTML='<div class="nb-nav-more-heading"><strong>更多导航</strong><button type="button" aria-label="关闭更多导航">×</button></div><ul></ul>';document.body.appendChild(panel);var overflow=panel.querySelector('ul');
        function close(focus){if(panel.hidden)return;panel.hidden=true;button.setAttribute('aria-expanded','false');if(focus&&button.isConnected&&!more.hidden)button.focus();}
        function position(){if(panel.hidden)return;var a=button.getBoundingClientRect(),h=header.getBoundingClientRect();panel.style.left=Math.max(8,Math.min(h.right+10,innerWidth-panel.offsetWidth-8))+'px';panel.style.top=Math.max(8,Math.min(a.top,innerHeight-panel.offsetHeight-8))+'px';}
        function open(){if(more.hidden)return;panel.hidden=false;button.setAttribute('aria-expanded','true');position();var first=overflow.querySelector('a[href],button');if(first)first.focus();}
        button.addEventListener('click',function(){if(panel.hidden)open();else close(true);});panel.querySelector('button').addEventListener('click',function(){close(true);});
        document.addEventListener('pointerdown',function(event){if(!panel.hidden&&!panel.contains(event.target)&&!more.contains(event.target))close(false);});
        document.addEventListener('keydown',function(event){if(panel.hidden)return;if(event.key==='Escape'){event.preventDefault();close(true);}else if(event.key==='ArrowDown'||event.key==='ArrowUp'){var links=Array.from(panel.querySelectorAll('a[href],button')).filter(function(e){return e.getClientRects().length;}),i=links.indexOf(document.activeElement);event.preventDefault();links[(i+(event.key==='ArrowDown'?1:-1)+links.length)%links.length].focus();}});
        document.addEventListener('focusin',function(event){if(!panel.hidden&&!panel.contains(event.target)&&!more.contains(event.target))close(false);});
        panel.addEventListener('click',function(event){if(event.target.closest('a[href]'))close(false);});
        function height(node){var style=getComputedStyle(node);return node.getBoundingClientRect().height+(parseFloat(style.marginTop)||0)+(parseFloat(style.marginBottom)||0);}
        function available(){var bottom=Math.min(innerHeight,header.getBoundingClientRect().bottom);if(footer&&getComputedStyle(footer).display!=='none'){var f=footer.getBoundingClientRect();if(f.height&&f.top>0&&f.left<header.getBoundingClientRect().right&&f.right>header.getBoundingClientRect().left)bottom=Math.min(bottom,f.top);}return Math.max(0,bottom-list.getBoundingClientRect().top-(parseFloat(getComputedStyle(box).paddingBottom)||0)-3);}
        var busy=false;
        function layout(){
            if(busy)return;busy=true;var focused=document.activeElement,wasInside=panel.contains(focused);close(wasInside);
            var reference=more;for(var k=items.length-1;k>=0;k--){if(items[k].parentNode!==list||items[k].nextElementSibling!==reference)list.insertBefore(items[k],reference);reference=items[k];}header.classList.remove('nb-nav-tight');
            if(!desktop.matches){more.hidden=true;panel.hidden=true;header.classList.remove('nb-nav-overflow-ready');busy=false;return;}
            header.classList.add('nb-nav-overflow-ready');more.hidden=false;
            var reserve=height(more),space=available();if(space<reserve){header.classList.add('nb-nav-tight');space=available();}
            var sizes=items.map(height),total=sizes.reduce(function(a,b){return a+b;},0),hidden=new Set();
            if(total>space+.5){var budget=Math.max(0,space-reserve),candidates=items.map(function(n,i){return i;}).reverse().filter(function(i){return !priority(items[i]);}).concat(items.map(function(n,i){return i;}).reverse().filter(function(i){return priority(items[i]);}));for(var c=0;c<candidates.length&&total>budget+.5;c++){var i=candidates[c];hidden.add(items[i]);total-=sizes[i];}}
            items.forEach(function(item){if(hidden.has(item))overflow.appendChild(item);});more.hidden=!hidden.size;
            var current=!!overflow.querySelector('[aria-current="page"],li.active,li.current-menu-item,li.navbar-active');button.classList.toggle('is-current',current);button.setAttribute('aria-label',current?'更多导航，包含当前页面':'更多导航');button.title=current?'更多导航，包含当前页面':'更多导航';
            var focusedItem=items.find(function(item){return item===focused||item.contains(focused);});if(focusedItem&&panel.hidden){if(hidden.has(focusedItem))button.focus({preventScroll:true});else if(focused.isConnected)focused.focus({preventScroll:true});}
            header.style.setProperty('--nb-nav-room',Math.max(reserve,space)+'px');busy=false;
        }
        var frame=0;function schedule(){if(frame)return;frame=requestAnimationFrame(function(){frame=0;layout();});}
        if(window.ResizeObserver){var observer=new ResizeObserver(schedule);observer.observe(header);observer.observe(box);if(footer)observer.observe(footer);}
        if(window.MutationObserver)new MutationObserver(schedule).observe(document.documentElement,{attributes:true,attributeFilter:['class']});
        window.addEventListener('resize',schedule);window.addEventListener('load',schedule);document.addEventListener('NuliBlog:nav-set',schedule);if(desktop.addEventListener)desktop.addEventListener('change',schedule);else desktop.addListener(schedule);
        if(document.fonts&&document.fonts.ready)document.fonts.ready.then(schedule);layout();
    }
    if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
