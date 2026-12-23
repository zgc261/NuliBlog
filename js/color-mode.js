(function () {
    'use strict';
    var root = document.documentElement;
    var key = 'NuliBlog-color-mode';
    function apply(dark) {
        root.toggleAttribute('data-nb-dark', dark);
        document.querySelectorAll('.nb-mode-toggle').forEach(function (button) {
            button.setAttribute('aria-pressed', String(dark));
            button.title = dark ? '切换到浅色模式' : '切换到暗色模式';
        });
    }
    function fitToolbarTags() {
        var more = document.querySelector('.nb-tags-more');
        if (!more) return;
        var row = more.parentElement;
        var tags = Array.from(row.querySelectorAll('.nb-hot-tag'));
        function fit() {
            tags.forEach(function (tag) { tag.hidden = false; });
            for (var i = tags.length - 1; i >= 0 && row.scrollWidth > row.clientWidth; i--) {
                tags[i].hidden = true;
            }
        }
        fit();
        if (typeof ResizeObserver === 'function') new ResizeObserver(fit).observe(row);
        else window.addEventListener('resize', fit);
        if (document.fonts) document.fonts.ready.then(fit);
    }
    function initialize() {
        fitToolbarTags();
        apply(root.hasAttribute('data-nb-dark'));
        document.querySelectorAll('.nb-mode-toggle').forEach(function (button) {
            button.hidden = false;
            button.addEventListener('click', function () {
                var dark = !root.hasAttribute('data-nb-dark');
                apply(dark);
                try { localStorage.setItem(key, dark ? 'dark' : 'light'); } catch (error) {}
            });
        });
        window.addEventListener('storage', function (event) {
            if (event.key === key || event.key === null) apply(event.newValue === 'dark');
        });
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initialize, { once: true });
    } else {
        initialize();
    }
}());
