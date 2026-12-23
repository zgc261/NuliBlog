(function () {
    'use strict';
    if (window.NuliBlogMedia) return;
    function escape(value) { return String(value || '').replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
    function url(value) {
        if (typeof value !== 'string' || !value.trim() || /[\u0000-\u0020\u007f\\]/.test(value)) return '';
        if (!/^https?:\/\//i.test(value) && !/^\/(?!\/)/.test(value)) return '';
        try { var parsed = new URL(value, location.href); return /^https?:$/.test(parsed.protocol) && !parsed.username && !parsed.password ? parsed.href : ''; } catch (_) { return ''; }
    }
    var serial=0;
    function validate(data) {
        if (!data || !/^(video|audio)$/.test(data.type) || typeof data.src !== 'string' || data.src.length > 2048 || !url(data.src)) return null;
        var out = {type:data.type, src:url(data.src)};
        for (var key of ['title','artist','caption','poster']) {
            if (data[key] != null && (typeof data[key] !== 'string' || data[key].length > 2048)) return null;
            out[key] = data[key] || '';
        }
        if (out.poster && !url(out.poster)) return null;
        out.poster = out.poster ? url(out.poster) : '';
        out.preload=data.preload===undefined?'auto':data.preload;
        if(!['auto','metadata','none'].includes(out.preload))return null;
        if(data.autoplay!==undefined&&![true,false,'true','false'].includes(data.autoplay))return null;
        out.autoplay=data.autoplay===true||data.autoplay==='true';
        return out;
    }
    function collection(data) {
        if(!data || !/^(video|audio)$/.test(data.type))return null;
        if(!data.items)return validate(data);
        var layout=data.layout||'list';
        if(!['single','list','grid','playlist'].includes(layout)||(layout==='grid'&&data.type!=='video')||!Array.isArray(data.items)||!data.items.length||data.items.length>50)return null;
        if(data.columns!=null&&![2,3].includes(data.columns))return null;
        var items=data.items.map(function(item){return item&&validate(Object.assign({},item,{type:data.type}));});
        if(items.some(function(item){return !item;})||(layout==='single'&&items.length!==1))return null;
        return {type:data.type,layout:layout,columns:data.columns||2,items:items};
    }
    function literal(source) {
        var runs = source.match(/`+/g) || [], size = Math.max.apply(null, [3].concat(runs.map(function (r) { return r.length + 1; }))), fence = '`'.repeat(size);
        return fence + 'text\n' + source + '\n' + fence;
    }
    function markdown(source) {
        var lines = String(source).split('\n'), output = [], fence = null;
        for (var i = 0; i < lines.length; i++) {
            var line = lines[i], code = /^ {0,3}(`{3,}|~{3,})/.exec(line);
            if (fence) {
                output.push(line);
                if (new RegExp('^ {0,3}' + fence.char + '{' + fence.size + ',}[ \\t]*\\r?$').test(line)) fence = null;
                continue;
            }
            if (code) { fence = {char:code[1][0], size:code[1].length}; output.push(line); continue; }
            var start = /^:::(video|audio)(?:[ \t]+([^\r]*?))?[ \t]*\r?$/.exec(line);
            if (!start) { output.push(line); continue; }
            var end = i + 1;
            while (end < lines.length && !/^:::[ \t]*\r?$/.test(lines[end])) end++;
            if (end === lines.length) { output.push(literal(lines.slice(i).join('\n'))); break; }
            var config={type:start[1],layout:'single',columns:2},seen={},valid=true;
            (start[2]||'').trim().split(/\s+/).filter(Boolean).forEach(function(part){var pair=/^(layout|columns)=([a-z0-9]+)$/.exec(part);if(!pair||seen[pair[1]]){valid=false;return;}seen[pair[1]]=true;config[pair[1]]=pair[1]==='columns'?Number(pair[2]):pair[2];});
            var item={type:start[1]},items=[];
            lines.slice(i+1,end).forEach(function(row){
                if(!row.trim())return;
                if(/^---[ \t]*\r?$/.test(row)){items.push(item);item={type:start[1]};return;}
                var pair=/^(src|poster|title|caption|artist|preload|autoplay):[ \t]*(.*?)\r?$/.exec(row);
                if(!pair||Object.prototype.hasOwnProperty.call(item,pair[1])){valid=false;return;}
                item[pair[1]]=pair[2];
            });
            items.push(item);config.items=items;
            var checked=valid&&end-i<1000?collection(config):null;
            output.push(checked ? '\n<!--nb-media:'+encodeURIComponent(JSON.stringify(checked))+'-->\n'+'\n'.repeat(Math.max(0,end-i-2)):literal(lines.slice(i,end+1).join('\n')));
            i = end;
        }
        return output.join('\n');
    }
    function renderItem(data) {
        data = validate(data); if (!data) return '';
        var title = data.title || (data.type === 'video' ? '视频' : '音频');
        return '<figure class="nb-media nb-media-' + data.type + '" data-nb-media>' +
            '<figcaption class="nb-media-heading"><strong>' + escape(title) + '</strong>' + (data.artist ? '<span>' + escape(data.artist) + '</span>' : '') + '</figcaption>' +
            '<' + data.type + ' controls controlslist="nodownload" preload="'+data.preload+'"'+(data.autoplay?' autoplay':'')+' aria-label="' + escape(title) + '"' + (data.type === 'video' ? ' playsinline' + (data.poster ? ' poster="' + escape(data.poster) + '"' : '') : '') + ' src="' + escape(data.src) + '">浏览器不支持播放此媒体。</' + data.type + '>' +
            (data.caption ? '<p class="nb-media-caption">' + escape(data.caption) + '</p>' : '') +
            '<div class="nb-media-footer"><span class="nb-media-status" role="status" aria-live="polite"></span></div></figure>\n';
    }
    function render(data) {
        data=collection(data);if(!data)return '';
        if(!data.items)return renderItem(data);
        if(data.layout==='single')return renderItem(data.items[0]);
        if(data.layout!=='playlist')return '<div class="nb-media-group nb-media-group-'+data.layout+' nb-media-group-'+data.type+'" data-nb-media-columns="'+data.columns+'">'+data.items.map(renderItem).join('')+'</div>\n';
        var id='nb-media-tracks-'+(++serial);
        var tracks=data.items.map(function(item,index){
            var title=item.title||(data.type==='video'?'视频':'音频')+' '+(index+1);
            return '<button type="button" class="nb-media-track" data-nb-media-track="'+escape(JSON.stringify(item))+'" aria-pressed="'+(index===0?'true':'false')+'"'+(index>=2?' hidden':'')+'><span class="nb-media-track-index">'+String(index+1).padStart(2,'0')+'</span><span class="nb-media-track-info"><strong>'+escape(title)+'</strong>'+(item.artist?'<span>'+escape(item.artist)+'</span>':'')+'</span><span aria-hidden="true">▷</span></button>';
        }).join('');
        return '<section class="nb-media-playlist" aria-label="'+(data.type==='video'?'视频':'音频')+'播放列表">'+renderItem(data.items[0])+'<div class="nb-media-tracks" id="'+id+'" role="group" aria-label="选择播放内容">'+tracks+'</div>'+(data.items.length>2?'<button type="button" class="nb-media-expand" data-nb-media-expand aria-expanded="false" aria-controls="'+id+'">展开其余 '+(data.items.length-2)+' 项</button>':'')+'</section>\n';

    }
    // Compose with the existing properties/gallery hooks; no editor vendor change required.
    var previousBody = window.NuliBlogMarkdownBody;
    window.NuliBlogMarkdownBody = function (source) { return markdown(previousBody ? previousBody(source) : source); };
    var previousRenderer = window.NuliBlogGalleryRenderer;
    window.NuliBlogGalleryRenderer = function (renderer) {
        renderer = previousRenderer ? previousRenderer(renderer) : renderer;
        var html = renderer.html;
        renderer.html = function (raw) {
            var match = /^<!--nb-media:([^<>]{1,2000000})-->$/.exec(raw.trim());
            if (match) { try { var result = render(JSON.parse(decodeURIComponent(match[1]))); if (result) return result; } catch (_) {} return ''; }
            return html.call(this, raw);
        };
        return renderer;
    };
    function init() {
        document.addEventListener('click',function(event){
            var toggle=event.target.closest&&event.target.closest('[data-nb-media-expand]');
            if(toggle){var owner=toggle.closest('.nb-media-playlist');if(!owner)return;var expanded=toggle.getAttribute('aria-expanded')!=='true',tracks=owner.querySelectorAll('[data-nb-media-track]');tracks.forEach(function(track,index){track.hidden=!expanded&&index>=2;});toggle.setAttribute('aria-expanded',String(expanded));toggle.textContent=expanded?'收起列表':'展开其余 '+(tracks.length-2)+' 项';return;}

            var button=event.target.closest&&event.target.closest('[data-nb-media-track]');if(!button)return;
            var group=button.closest('.nb-media-playlist'),data;
            try{data=validate(JSON.parse(button.dataset.nbMediaTrack));}catch(_){return;}
            if(!group||!data)return;
            var figure=group.querySelector('.nb-media'),player=figure.querySelector('audio,video'),title=data.title||(data.type==='video'?'视频':'音频');
            player.preload=data.preload;player.autoplay=data.autoplay;
            var same=player.src===data.src;
            if(!same){player.pause();player.src=data.src;if(data.type==='video'){if(data.poster)player.poster=data.poster;else player.removeAttribute('poster');}player.load();}
            player.setAttribute('aria-label',title);figure.querySelector('.nb-media-heading strong').textContent=title;
            var artist=figure.querySelector('.nb-media-heading span');if(!artist){artist=document.createElement('span');figure.querySelector('.nb-media-heading').appendChild(artist);}artist.textContent=data.artist;
            var caption=figure.querySelector('.nb-media-caption');if(!caption){caption=document.createElement('p');caption.className='nb-media-caption';figure.querySelector('.nb-media-footer').before(caption);}caption.textContent=data.caption;caption.hidden=!data.caption;
            group.querySelectorAll('[data-nb-media-track]').forEach(function(track){track.setAttribute('aria-pressed',String(track===button));});
            var status=figure.querySelector('.nb-media-status');status.textContent='';
            var playing=player.play();if(playing&&playing.catch)playing.catch(function(error){if(error.name!=='AbortError')status.textContent='未能开始播放，请使用播放器重试。';});
        });
        // Editor.md's sanitizer may drop controlslist; restore this fixed browser hint
        // after each render without changing preload or forcing playback.
        function controls(scope){
            if(!scope.querySelectorAll)return;
            var players=Array.from(scope.querySelectorAll('.nb-media audio,.nb-media video'));
            if(scope.matches&&scope.matches('.nb-media audio,.nb-media video'))players.push(scope);
            players.forEach(function(player){if(player.getAttribute('controlslist')!=='nodownload')player.setAttribute('controlslist','nodownload');});
        }
        function observe(){controls(document);if(window.MutationObserver)new MutationObserver(function(changes){changes.forEach(function(change){change.addedNodes.forEach(function(node){if(node.nodeType===1)controls(node);});});}).observe(document.body,{childList:true,subtree:true});}
        if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',observe);else observe();
        // Capture also handles media introduced by later Markdown renders.
        document.addEventListener('play', function (event) {
            var player = event.target;
            if (!player.matches || !player.matches('.nb-media audio,.nb-media video')) return;
            document.querySelectorAll('.nb-media audio,.nb-media video').forEach(function (other) { if (other !== player) other.pause(); });
            var status = player.closest('.nb-media').querySelector('.nb-media-status'); if (status) status.textContent = '';
        }, true);
        document.addEventListener('error', function (event) {
            var player = event.target;
            if (!player.matches || !player.matches('.nb-media audio,.nb-media video')) return;
            var status = player.closest('.nb-media').querySelector('.nb-media-status');
            if (status) status.textContent = '暂时无法播放，请检查链接、访问权限或文件格式。';
        }, true);
        window.addEventListener('pagehide', function () { document.querySelectorAll('.nb-media audio,.nb-media video').forEach(function (player) { player.pause(); }); });
    }
    window.NuliBlogMedia = {markdown:markdown, render:render, validate:validate, collection:collection};
    init();
})();
