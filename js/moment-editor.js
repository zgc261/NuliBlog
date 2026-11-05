(function () {
    'use strict';
    var script = document.currentScript;
    function init() {
        var form = document.getElementById('edit'), title = document.getElementById('edtTitle');
        var template = document.getElementById('cmbTemplate'), type = document.getElementById('edtType');
        if (!form || !title || !template || !type || type.value !== '0') return;
        var id = document.getElementById('edtID'), date = document.getElementById('edtDateTime');
        var unnamed = script ? script.dataset.unnamed || '' : '';
        var today = script ? script.dataset.today || '' : '';
        var original = { blur:title.getAttribute('onblur'), focus:title.getAttribute('onfocus'), placeholder:title.getAttribute('placeholder') };
        var note = document.createElement('small'); note.className = 'nuliblog-moment-title-note'; note.hidden = true;
        title.insertAdjacentElement('afterend', note);
        function isMoment() { return template.value === 'article-moment'; }
        function defaultTitle() {
            var match = date && /^(\d{4})-(\d{2})-(\d{2})(?:[ T]|$)/.exec(date.value.trim());
            var valid = false;
            if (match) {
                var check = new Date(Date.UTC(Number(match[1]), Number(match[2]) - 1, Number(match[3])));
                valid = check.getUTCFullYear() === Number(match[1]) && check.getUTCMonth() + 1 === Number(match[2]) && check.getUTCDate() === Number(match[3]);
            }
            return '说说 ' + (valid ? match[1] + '/' + match[2] + '/' + match[3] : today);
        }
        function empty() { return !title.value.replace(/[\s\u00a0\u3000\uFEFF]/g, '') || (id && id.value === '0' && unnamed && title.value === unnamed); }
        function update() {
            var active = isMoment(); note.hidden = !active;
            if (active) {
                title.removeAttribute('onblur'); title.removeAttribute('onfocus');
                if (empty()) title.value = '';
                title.placeholder = '可留空，自动生成：' + defaultTitle();
                note.textContent = '标题可留空，发布或保存时自动使用“' + defaultTitle() + '”；手动填写的标题会保留。';
            } else {
                ['blur','focus'].forEach(function (name) {
                    if (original[name] === null) title.removeAttribute('on' + name); else title.setAttribute('on' + name, original[name]);
                });
                if (original.placeholder === null) title.removeAttribute('placeholder'); else title.setAttribute('placeholder', original.placeholder);
            }
        }
        function fill() { if (isMoment() && empty()) title.value = defaultTitle(); }
        template.addEventListener('change', update);
        if (date) { date.addEventListener('change', update); date.addEventListener('input', update); }
        // Capture before native/editor click handlers read the form; also cover keyboard submission.
        form.addEventListener('click', function (event) { if (event.target.closest('input[type=submit],button[type=submit],#btnPost')) fill(); }, true);
        form.addEventListener('submit', fill, true);
        update();
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
