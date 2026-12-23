(function () {
    'use strict';
    if (window.NuliBlogMarkdownBody) return;
    var keys = ['location','shot_date','camera','lens','cover','summary','series','layout','banner','cover_layout','subtitle','audience','status','author','product_brand','product_model','product_category','purchase_date','product_status'];
    function parse(source) {
        source=String(source);
        var match=/^\uFEFF?---[ \t]*\r?\n([\s\S]{0,16384}?)\r?\n---[ \t]*(?:\r?\n|$)/.exec(source), properties=Object.create(null);
        if(!match)return {body:source,properties:properties,recognized:false};
        var known=false;
        match[1].split(/\r?\n/).forEach(function(line){var pair=/^([a-z_]+):[ \t]*(.*)$/.exec(line);if(!pair||keys.indexOf(pair[1])<0)return;known=true;var value=pair[2].trim();if(/^".*"$|^'.*'$/.test(value))value=value.slice(1,-1);properties[pair[1]]=value;});
        return {body:known?source.slice(match[0].length):source,properties:properties,recognized:known};
    }
    window.NuliBlogParseProperties=parse;
    window.NuliBlogMarkdownBody=function(source){var body=parse(source).body;return window.NuliBlogGallery?window.NuliBlogGallery.markdown(body):body;};
    function init(){
        var form=document.getElementById('edit'), template=document.getElementById('cmbTemplate');
        if(!form||!template)return;
        var note=document.createElement('details');note.className='nuliblog-property-help';
        note.style.cssText='margin:12px 0;padding:10px 14px;border:1px solid #dbe3f2;border-radius:8px;background:#f6f8fc;color:#42516a;font-size:13px;box-sizing:border-box;width:100%;clear:both;float:none;text-align:left';
        var summary=document.createElement('summary');summary.textContent='NuliBlog · Markdown 展示属性（可选）';note.appendChild(summary);
        var text=document.createElement('p');text.textContent='将属性块放在 Markdown 源码最前面。属性不会出现在预览或正文；摄影可设置拍摄资料和排版，系列汇总可设置书籍封面、导语和读者信息，独立页面可用 banner 覆盖标题背景。不填写时沿用原样式。';note.appendChild(text);
        var example=document.createElement('pre');example.style.whiteSpace='pre-wrap';example.textContent='---\nlocation: 江苏 · 苏州\nshot_date: 2026-11-04\ncamera: 相机型号\nlens: 镜头型号\ncover: https://example.com/cover.jpg\nsummary: 雨后的城市光影\nseries: 城市漫步\nlayout: single\nbanner: https://example.com/banner.jpg\n---\n\n在这里继续编写正文。';note.appendChild(example);
        var hint=document.createElement('p');hint.textContent='layout 可选 single（单列）、grid（网格）、justified（拼接）、masonry（瀑布流）、caption（图片＋侧注）。只支持单行属性，不支持嵌套 YAML。删除属性行即可取消对应设置；图片说明可用 ![替代文字](图片网址 "图片说明")。';note.appendChild(hint);
        var seriesExample=document.createElement('pre');seriesExample.style.cssText='white-space:pre-wrap;overflow-wrap:anywhere;margin:12px 0';seriesExample.textContent='系列封面示例：\n---\ncover: /images/series-cover.jpg\ncover_layout: left\nsubtitle: 从整车架构到软硬件方案\nsummary: 系统梳理智能座舱的技术基础与设计方法。\naudience: 座舱产品经理、开发工程师\nstatus: ongoing\n---';note.appendChild(seriesExample);
        var seriesHint=document.createElement('p');seriesHint.textContent='cover_layout 可选 left（左封面）或 right（右封面）；status 可选 ongoing（持续更新）、completed（已完结）、planned（规划中）。author 可覆盖默认作者。三级目录在主题后台编排，无需在这里写嵌套 YAML。';note.appendChild(seriesHint);
        var productExample=document.createElement('pre');productExample.style.cssText='white-space:pre-wrap;overflow-wrap:anywhere;margin:12px 0';productExample.textContent='产品资料示例（普通文章）：\n---\nproduct_brand: 德生\nproduct_model: PL-660\nproduct_category: 收音机\npurchase_date: 2014-10-14\nproduct_status: in_use\ncover: https://example.com/pl660.jpg\nsummary: 功能特点与使用体验。\n---\n状态可选 in_use（在用）、collected（收藏）、transferred（已转让）、planned（计划购入）。在页面内容 → 产品汇总中关联这篇文章。';note.appendChild(productExample);
        note.open=false;
        note.querySelectorAll('summary,p,pre').forEach(function(node){node.style.setProperty('text-align','left','important');});
        example.style.overflowWrap='anywhere';example.style.margin='12px 0';summary.style.cursor='pointer';
        var content=document.getElementById('divContent'),left=document.getElementById('divEditLeft');
        if(content)content.insertAdjacentElement('afterend',note);
        else if(left)left.appendChild(note);
        else form.appendChild(note);
    }
    if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
