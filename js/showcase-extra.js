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

    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
