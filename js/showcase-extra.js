(function () {
    'use strict';
    function init() {
        var root = document.querySelector('[data-showcase]');
        if (!root) return;
        root.querySelectorAll('.showcase-reading-cover img,.showcase-photo-open img,.showcase-moment-image img,.gallery-item-cover img,.moment-stream-images img').forEach(function (img) {
            function fallback() {
                img.hidden = true;
                var message = img.parentElement.querySelector('.showcase-photo-fallback');
                if (message) message.hidden = false;
                if (img.closest('.showcase-moment-image')) img.parentElement.hidden = true;
            }
            img.addEventListener('error', fallback);
            if (img.complete && !img.naturalWidth) fallback();
        });
        var input = root.querySelector('[data-taxonomy-search]');
        if (input) {
            var entries = Array.from(root.querySelectorAll('[data-taxonomy-item]'));
            function filter() {
                var query = input.value.trim().toLocaleLowerCase(), count = 0;
                entries.forEach(function (entry) {
                    entry.hidden = query && entry.dataset.search.toLocaleLowerCase().indexOf(query) < 0;
                    if (!entry.hidden) count++;
                });
                root.querySelector('[data-taxonomy-count]').textContent = '显示 ' + count + ' / ' + entries.length + ' 项';
                root.querySelector('[data-taxonomy-empty]').hidden = count !== 0;
            }
            input.addEventListener('input', filter); filter();
        }
        if (['gallery', 'photography', 'moments', 'moment', 'photo'].indexOf(root.dataset.showcase) === -1) return;
        var dialog = document.createElement('dialog');
        if (typeof dialog.showModal !== 'function') return;
        dialog.className = 'showcase-lightbox';
        dialog.setAttribute('aria-label', '照片查看器');
        dialog.innerHTML = '<div class="showcase-lightbox-bar"><h2 class="showcase-lightbox-title"></h2><div class="showcase-lightbox-actions"><button type="button" data-lightbox-fullscreen aria-pressed="false">全屏</button><button type="button" data-lightbox-close aria-label="关闭照片查看器">关闭 ×</button></div></div><div class="showcase-lightbox-stage"><img alt=""><span class="showcase-lightbox-error" hidden>图片暂时无法加载，请稍后重试。</span></div><div class="showcase-lightbox-footer"><p class="showcase-lightbox-caption"></p><div class="showcase-lightbox-controls"><button type="button" data-lightbox-prev aria-label="上一张照片">←</button><span class="showcase-lightbox-counter" role="status" aria-live="polite"></span><button type="button" data-lightbox-next aria-label="下一张照片">→</button></div></div>';
        document.body.appendChild(dialog);
        var index = 0, active = [], opener;
        var fullButton=dialog.querySelector('[data-lightbox-fullscreen]');
        function fullState(){var full=document.fullscreenElement===dialog||dialog.classList.contains('is-window-fullscreen');fullButton.textContent=full?'退出全屏':'全屏';fullButton.setAttribute('aria-pressed',String(full));}
        fullButton.addEventListener('click',async function(){
            if(document.fullscreenElement===dialog){try{await document.exitFullscreen();}catch(ignore){}}
            else if(dialog.classList.contains('is-window-fullscreen'))dialog.classList.remove('is-window-fullscreen');
            else{try{if(!dialog.requestFullscreen)throw new Error('unsupported');await dialog.requestFullscreen();}catch(ignore){dialog.classList.add('is-window-fullscreen');}}
            fullState();
        });
        document.addEventListener('fullscreenchange',fullState);
        dialog.addEventListener('cancel',function(event){if(dialog.classList.contains('is-window-fullscreen')){event.preventDefault();dialog.classList.remove('is-window-fullscreen');fullState();}});

        var photo = dialog.querySelector('img'), error = dialog.querySelector('.showcase-lightbox-error');
        function show(next) {
            index = (next + active.length) % active.length;
            var link = active[index];
            dialog.querySelector('.showcase-lightbox-title').textContent = link.dataset.title;
            dialog.querySelector('.showcase-lightbox-caption').textContent = link.dataset.caption;
            dialog.querySelector('.showcase-lightbox-counter').textContent = (index + 1) + ' / ' + active.length;
            dialog.querySelector('[data-lightbox-prev]').hidden = active.length < 2;
            dialog.querySelector('[data-lightbox-next]').hidden = active.length < 2;
            photo.hidden = false; error.hidden = true;
            photo.alt = link.dataset.title;
            photo.src = link.href;
        }
        photo.addEventListener('error', function () { photo.hidden = true; error.hidden = false; });
        root.addEventListener('click', function (event) {
            var clicked = event.target.closest('[data-gallery-open]');
            if (!clicked || !root.contains(clicked)) return;
            var link = clicked.hasAttribute('data-gallery-copy') ? clicked.closest('[data-showcase-card]').querySelector('[data-gallery-open]:not([data-gallery-copy])') : clicked;
            var group = link.dataset.galleryGroup || '';
            active = Array.from(root.querySelectorAll('[data-gallery-open]')).filter(function (item) {
                var card = item.closest('[data-showcase-card]');
                return !item.hasAttribute('data-gallery-copy') && (!card || !card.hidden) && (!group || item.dataset.galleryGroup === group);
            });
            var selected = active.indexOf(link);
            if (selected < 0) return;
            event.preventDefault(); opener = clicked; show(selected); dialog.showModal();
        });
        dialog.querySelector('[data-lightbox-close]').addEventListener('click', function () { dialog.close(); });
        dialog.querySelector('[data-lightbox-prev]').addEventListener('click', function () { show(index - 1); });
        dialog.querySelector('[data-lightbox-next]').addEventListener('click', function () { show(index + 1); });
        dialog.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowLeft') { event.preventDefault(); show(index - 1); }
            if (event.key === 'ArrowRight') { event.preventDefault(); show(index + 1); }
        });
        dialog.addEventListener('click', function (event) {
            var rect = dialog.getBoundingClientRect();
            if (event.target === dialog && (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom)) dialog.close();
        });
        dialog.addEventListener('close', function () { if(document.fullscreenElement===dialog)document.exitFullscreen().catch(function(){});dialog.classList.remove('is-window-fullscreen');fullState();photo.removeAttribute('src'); if (opener && opener.isConnected) opener.focus(); });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
