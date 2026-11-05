(function () {
    'use strict';
    function init() {
        var gallery = document.querySelector('[data-gallery-layout]');
        if (gallery) {
            var key = 'NuliBlog-gallery-layout', preferred = 'grid-2';
            try { var saved = localStorage.getItem(key); if (['list','grid-2','grid-3'].indexOf(saved) >= 0) preferred = saved; } catch (ignore) {}
            var small = window.matchMedia('(max-width:600px)');
            function apply() {
                var effective = small.matches && preferred === 'grid-3' ? 'grid-2' : preferred;
                gallery.dataset.galleryLayout = effective;
                gallery.querySelectorAll('[data-gallery-layout-button]').forEach(function (button) { button.setAttribute('aria-pressed', String(button.dataset.galleryLayoutButton === effective)); });
            }
            gallery.querySelectorAll('[data-gallery-layout-button]').forEach(function (button) {
                button.addEventListener('click', function () { preferred = button.dataset.galleryLayoutButton; try { localStorage.setItem(key, preferred); } catch (ignore) {} apply(); });
            });
            if (small.addEventListener) small.addEventListener('change', apply); else small.addListener(apply);
            apply();
        }
        var texts = Array.from(document.querySelectorAll('[data-moment-text]'));
        function measure() {
            texts.forEach(function (text) {
                var button = text.parentElement.querySelector('[data-moment-expand]');
                if (!button) return;
                button.hidden = !text.classList.contains('is-expanded') && text.scrollHeight <= text.clientHeight + 2;
            });
        }
        texts.forEach(function (text) {
            var button = text.parentElement.querySelector('[data-moment-expand]');
            if (button) button.addEventListener('click', function () {
                var open = text.classList.toggle('is-expanded'); button.setAttribute('aria-expanded', String(open)); button.textContent = open ? '收起' : '展开'; measure();
            });
        });
        if (window.ResizeObserver && texts.length) { var observer = new ResizeObserver(measure); texts.forEach(function (text) { observer.observe(text); }); }
        measure(); window.addEventListener('resize', measure); window.addEventListener('load', measure);
        if (document.fonts && document.fonts.ready) document.fonts.ready.then(measure);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
