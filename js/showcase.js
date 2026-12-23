(function () {
    'use strict';
    function init() {
        document.querySelectorAll('[data-showcase]').forEach(function (root) {
            root.querySelectorAll('.product-cover img,.showcase-avatar img,.showcase-profile-avatar img,.showcase-project-cover img,.showcase-detail-cover img').forEach(function (img) {
                function fallback() { img.hidden = true; }
                img.addEventListener('error', fallback);
                if (img.complete && !img.naturalWidth) fallback();
            });
            var filter = root.querySelector('[data-showcase-filter]');
            if (filter && filter.closest('[data-showcase]') !== root) filter = null;
            if (filter) {
                var cards = Array.from(root.querySelectorAll('[data-showcase-card]')).filter(function (card) { return card.closest('[data-showcase]') === root; });
                var search = filter.querySelector('[data-showcase-search]');
                var group = '';
                var owner = root.querySelector('[data-project-owner-filter]');
                if (owner) owner.addEventListener('change', update);
                var rating = root.querySelector('[data-rating-filter]');
                if(rating) rating.addEventListener('change',update);
                function update() {
                    var query = search.value.trim().toLocaleLowerCase(), count = 0;
                    cards.forEach(function (card) {
                        var visible = (!owner || !owner.value || (card.dataset.owner || 'personal') === owner.value) && (!rating || rating.value === '' || card.dataset.rating === rating.value) && (!group || card.dataset.group === group) && (!query || card.dataset.search.toLocaleLowerCase().indexOf(query) !== -1);
                        card.hidden = !visible;
                        if (visible) count++;
                    });
                    root.querySelectorAll('[data-card-group]').forEach(function (section) {
                        var visible = section.querySelectorAll('[data-showcase-card]:not([hidden])').length;
                        section.hidden = !visible;
                        section.querySelector('.showcase-section-title>span').textContent = visible + (' ' + (root.dataset.filterUnit || (root.dataset.showcase === 'links' ? '个站点' : '个项目')));
                    });
                    root.querySelector('[data-filter-count]').textContent = '显示 ' + count + ' / ' + cards.length + ' 项';
                    root.querySelector('[data-filter-empty]').hidden = count !== 0;
                }
                filter.querySelectorAll('[data-filter-group]').forEach(function (button) {
                    button.addEventListener('click', function () {
                        group = button.dataset.filterGroup;
                        filter.querySelectorAll('[data-filter-group]').forEach(function (item) { item.setAttribute('aria-pressed', String(item === button)); });
                        update();
                    });
                });
                search.addEventListener('input', update);
                update();
            }
            root.querySelectorAll('[data-copy]').forEach(function (button) {
                button.addEventListener('click', async function () {
                    var status = button.parentElement.querySelector('.showcase-copy-status');
                    try {
                        if (navigator.clipboard && window.isSecureContext) await navigator.clipboard.writeText(button.dataset.copy);
                        else {
                            var field = document.createElement('textarea');
                            field.value = button.dataset.copy;
                            field.style.cssText = 'position:fixed;left:-9999px;top:0';
                            document.body.appendChild(field); field.select();
                            var copied = document.execCommand('copy'); field.remove();
                            if (!copied) throw new Error('copy');
                            button.focus();
                        }
                        status.textContent = '已复制';
                    } catch (error) { status.textContent = '复制失败，请手动选择上方信息。'; }
                });
            });
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
