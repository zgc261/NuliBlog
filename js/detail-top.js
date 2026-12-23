(() => {
'use strict';
const lens = new URL('../images/detail-lens.svg',document.currentScript.src);
const icons = {
photo: `<svg class="project-icon" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round"><path d="M4 15h9l4-7h14l4 7h9v25H4Z"/><circle cx="24" cy="26" r="9"/></svg>`,
series: `<svg class="project-icon" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round"><path d="M24 17 14 42h20L24 17Zm-6 16h12M15 8Q6 17 15 26M33 8Q42 17 33 26M10 3Q-4 17 10 31M38 3Q52 17 38 31"/><circle cx="24" cy="17" r="4" fill="currentColor"/></svg>`,
project: `<svg class="project-icon" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="M4 37V10a3 3 0 0 1 3-3h12l5 6h17a3 3 0 0 1 3 3v21a4 4 0 0 1-4 4H8a4 4 0 0 1-4-4Z"/><path d="m18 22-5 5 5 5m12-10 5 5-5 5m-4-12-4 14"/></svg>`
};
const stamp=`<svg class="lens-postmark" aria-hidden="true" viewBox="0 0 206 136" xmlns="http://www.w3.org/2000/svg">
<defs>
<path id="njArc" d="M97 66a42 42 0 0 1 84 0"/>
<filter id="dryInk"><feTurbulence type="fractalNoise" baseFrequency=".55" numOctaves="3" seed="16" result="noise"/><feColorMatrix in="noise" values="0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 5 0 0 0 -1.65" result="grain"/><feComposite in="SourceGraphic" in2="grain" operator="in"/></filter>
</defs>
<g transform="rotate(-13 139 66)" filter="url(#dryInk)">
<g fill="none" stroke="currentColor" stroke-width="2.4"><path d="M5 54q14 -7 28 0t28 0t28 0"/><path d="M5 62q14 -7 28 0t28 0t28 0"/><path d="M5 70q14 -7 28 0t28 0t28 0"/><path d="M5 78q14 -7 28 0t28 0t28 0"/><circle cx="139" cy="66" r="55" stroke-width="3.4"/><circle cx="139" cy="66" r="50" stroke-width="1.2"/><circle cx="139" cy="58" r="23"/><circle cx="139" cy="58" r="18.5"/><path transform="rotate(0 139 58)" d="M134 49h22"/><path transform="rotate(60 139 58)" d="M134 49h22"/><path transform="rotate(120 139 58)" d="M134 49h22"/><path transform="rotate(180 139 58)" d="M134 49h22"/><path transform="rotate(240 139 58)" d="M134 49h22"/><path transform="rotate(300 139 58)" d="M134 49h22"/><path d="M94 80H184M103 99H175" stroke-width="1.7"/></g>
<g fill="currentColor" text-anchor="middle" font-family="Arial,sans-serif" font-weight="900">
<text font-size="12" letter-spacing="1.8"><textPath href="#njArc" startOffset="50%">PHOTO</textPath></text>
<text x="139" y="94" font-size="13" letter-spacing=".5"></text>
<text x="139" y="111" font-size="10" letter-spacing="1">摄影</text>
<circle cx="104" cy="60" r="2.6"/><circle cx="174" cy="60" r="2.6"/></g></g></svg>`;
const github=`<svg width="18" height="18" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M8 0a8 8 0 0 0-2.53 15.59c.4.07.55-.17.55-.38v-1.49c-2.23.49-2.7-.95-2.7-.95-.36-.92-.89-1.17-.89-1.17-.73-.5.06-.49.06-.49.8.06 1.22.83 1.22.83.71 1.22 1.87.87 2.33.67.07-.52.28-.87.51-1.07-1.78-.2-3.65-.89-3.65-3.96 0-.88.31-1.59.82-2.15-.08-.2-.35-1.02.08-2.12 0 0 .67-.22 2.2.82a7.6 7.6 0 0 1 4 0c1.53-1.04 2.2-.82 2.2-.82.43 1.1.16 1.92.08 2.12.51.56.82 1.27.82 2.15 0 3.08-1.87 3.75-3.65 3.95.29.25.54.74.54 1.5v2.18c0 .21.15.46.55.38A8 8 0 0 0 8 0Z"/></svg>`;
function node(tag, cls, text) {
    const el = document.createElement(tag);
    if (cls) el.className = cls;
    if (text) el.textContent = text;
    return el;
}
function mount() {
    const kind = document.documentElement.dataset.nbVisual;
    const photo = kind === 'photo', series = kind === 'series';
    const article = document.querySelector('.artshow.content');
    const bar = document.querySelector('section.toolbar');
    const old = article?.querySelector(photo ? '.special-post-heading' : series ? '.series-book' : '.showcase-project-hero');
    if (!window.CSSScopeRule || !window.ResizeObserver || !old || !bar || !old.querySelector('h1') || !window.CSS?.supports('selector(:has(*))')) return;
    const find = sel => old.querySelector(sel);
    const text = sel => find(sel)?.textContent.trim() || '';
    const words = article.querySelector('.words');
    const top = node('div'), wrap = node('div','wrap'), stage = node('div','stage');
    top.id = 'nb-detail-top';
    const intro = series ? node('div','series-intro') : wrap;
    const heading = node('h1');
    heading.innerHTML = icons[kind];
    heading.append(text('h1'));
    wrap.append(heading);
    const desc = photo ? text('.photo-summary') : series ?
        [text('.series-book-subtitle'),text('.series-book-summary')].filter(Boolean).join(' · ') : text('p:not(.showcase-updated)');
    if (desc) intro.append(node('p','lede',desc));
    const card = node('div','ticket'), band = node('div','band'), actions = node('div','actions'), meta = node('dl');
    const field = (key,value,wide=false) => {
        if (!value || /^(na|n\/a)$/i.test(value)) return;
        const item = node('div',wide?'path':'');
        item.append(node('dt','',key),node('dd','',value));
        meta.append(item);
    };
    const action = (label,href,primary=false,source=false) => {
        if (!href) return;
        const a = node('a',primary?'go':'',label);
        a.href = href;
        if (source) a.insertAdjacentHTML('afterbegin',github);
        if (!href.startsWith('#')) {a.target='_blank';a.rel='noopener noreferrer';}
        actions.append(a);
    };
    let cover = find('.series-book-cover img,.showcase-detail-cover img')?.src;
    const background = find('.heading-art img')?.src;
    const tools = find('.photo-layout-tools');
    if (photo) {
        const icon = node('img'); icon.src=lens;icon.alt='';
        band.append(icon,'拍摄信息',node('small','',[...old.querySelectorAll('dt')].find(e=>e.textContent==='系列')?.nextElementSibling.textContent));
        cover = document.querySelector('#nb-photo-cover')?.dataset.cover || words.querySelector('img')?.src || background;
        action('浏览影集 ↓','#nb-photo-start',true);
        action('摄影作品集',bar.querySelector('.nb-toolbar-back')?.href);
        old.querySelectorAll('.photo-properties dt').forEach(dt=>{if(dt.textContent!=='系列') field(dt.textContent,dt.nextElementSibling.textContent)});
        field('摄影',text('.moment-author strong'));
        field('发布时间',text('.moment-author time'),true);
    } else if (series) {
        band.append('系列信息',node('small','',text('.series-stat span:nth-child(2)')));
        old.querySelectorAll('.series-book-meta dt').forEach(dt=>field(dt.textContent,dt.nextElementSibling.textContent));
        field('内容更新',text('.series-stat span:last-child').replace(/^内容更新\s*/,''));
        old.querySelectorAll('.series-book-actions a').forEach(a=>action(a.textContent,a.getAttribute('href'),!a.hash));
        if (background) {const bg=node('img','series-banner');bg.src=background;bg.alt='';top.append(bg);}
        stage.append(intro);
    } else {
        band.append('项目信息',node('small','',text('.showcase-status')));
        old.querySelectorAll('.showcase-hero-actions a:not(.showcase-project-back)').forEach(a=>{
            const source = a.classList.contains('secondary');
            action(source?'源代码':'在线体验 ↗',!source && a.href.split('#')[0]===location.href.split('#')[0] ? bar.querySelector('.mobile-brand')?.href || a.href : a.href,!source,source);
        });
        const raw = words.querySelector('textarea')?.value || words.innerText;
        const pairs = new Map();
        for (const line of raw.slice(0,900).split('\n')) {
            const match = line.replace(/[*`]/g,'').match(/^\s*[-•]?\s*(适用平台|当前版本|适用插件|主题目录|运行环境|项目类型|部署环境)[：:]\s*(.{1,80})$/);
            if (match) pairs.set(match[1],match[2].trim());
        }
        for(const [key,value] of pairs) if(key!=='主题目录') field(key,value);
        if (!pairs.has('适用平台') && /PHP 的 Web 服务器/.test(raw)) field('适用平台','Web 浏览器');
        if (!pairs.has('运行环境') && /PHP cURL/.test(raw)) field('运行环境','PHP + cURL');
        field('最近更新',text('.showcase-updated').replace(/^最近更新\s*/,''));
        field('主题目录',pairs.get('主题目录'),true);
    }
    card.append(band,actions,meta);
    if(tools) {
        card.append(tools);
        tools.addEventListener('click',event=>{
            if(event.target.closest('button'))article.scrollIntoView();
        });
    }
    card.append(node('div','barcode'));
    stage.append(card);
    if (cover || photo) {
        const shot=node('button'), image=node('img'), dialog=node('dialog'), large=node('img');
        shot.id='nb-detail-shot';shot.type='button';image.alt=text('h1');
        shot.append(image,node('span','','⤢ 放大'));
        (series?intro:stage).append(shot);
        const close=node('button','exit','×');close.setAttribute('aria-label','关闭');
        dialog.append(large,close);top.append(dialog);
        close.onclick=()=>dialog.close();
        dialog.onclick=e=>{if(e.target===dialog)dialog.close()};
        let pos=0, images=[], start=0;
        const count=node('output');
        function show(index){
            pos=(index+images.length)%images.length;
            large.src=images[pos];large.alt=image.alt;
            count.textContent=(pos+1)+' / '+images.length;
        }
        if(photo){
            shot.insertAdjacentHTML('afterbegin',stamp);
            const date=[...old.querySelectorAll('dt')].find(e=>e.textContent==='拍摄日期')?.nextElementSibling.textContent || text('.moment-author time').slice(0,10);
            shot.querySelector('text[y="94"]').textContent=date.replaceAll('-','.');
            for(const dir of [-1,1]){
                const b=node('button',dir<0?'prev':'next',dir<0?'‹':'›');
                b.setAttribute('aria-label',dir<0?'上一张':'下一张');
                b.onclick=()=>show(pos+dir);dialog.append(b);
            }
            dialog.append(count);
            dialog.onkeydown=e=>{if(e.key==='ArrowLeft'||e.key==='ArrowRight'){e.preventDefault();show(pos+(e.key==='ArrowLeft'?-1:1))}};
            large.ontouchstart=e=>start=e.touches[0].clientX;
            large.ontouchend=e=>{const dx=e.changedTouches[0].clientX-start;if(Math.abs(dx)>50)show(pos+(dx<0?1:-1))};
        }
        function refresh(){
            const urls=photo?Array.from(words.querySelectorAll('img:not(.emoji)'),i=>i.dataset.src||i.src):[];
            images=[...new Set([cover,...urls].filter(Boolean))];
            shot.hidden=!images.length;
            if(!images.length)return;
            if(image.getAttribute('src')!==images[0]) image.src=images[0];
            if(photo) ['cover','second','third'].forEach((key,i)=>{
                const value=i===0?background||images[0]:images[i];
                if(value)top.style.setProperty('--'+key,'url('+JSON.stringify(value)+')');
            });
        }
        refresh();
        if(photo)new MutationObserver(refresh).observe(words,{childList:true,subtree:true});
        shot.onclick=()=>{refresh();show(0);dialog.showModal()};
    }
    old.remove();
    article.before(top);
    wrap.prepend(bar);wrap.append(stage);top.append(wrap);
    if(photo){const marker=node('div');marker.id='nb-photo-start';article.before(marker);}
    document.body.classList.add('has-detail-top');
    function position(){
        const y=Math.max(0,Math.round(top.getBoundingClientRect().bottom));
        document.body.style.setProperty('--detail-offset',y+'px');
        document.body.classList.toggle('detail-at-top',y>0);
    }
    position();new ResizeObserver(position).observe(top);
    addEventListener('scroll',position,{passive:true});
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',mount);
else mount();
})();
