(function () {
    'use strict';
    var form = document.getElementById('nb-showcase-form');
    if (!form) return;
    var status = form.querySelector('[data-admin-status]');
    var rowSequence = 0;
    function rowsOf(repeater) { return Array.from(repeater.querySelector('[data-rows]').children); }
    function setOpen(row, open) {
        var body = row.querySelector('[data-row-body]');
        if (!body.id) body.id = 'nb-row-body-' + (++rowSequence);
        row.querySelector('[data-row-toggle]').setAttribute('aria-controls', body.id);
        body.hidden = !open;
        row.querySelector('[data-row-toggle]').setAttribute('aria-expanded', String(open));
        row.classList.toggle('is-collapsed', !open);
    }
    function summarize(row, index) {
        var name = row.querySelector('input[name$="[name]"],input[name$="[title]"],textarea[name$="[text]"]');
        var title = name ? name.value.trim().replace(/\s+/g, ' ').slice(0,60) : row.dataset.rowName;
        row.querySelector('[data-row-title]').textContent = title || '未命名条目 ' + (index + 1);
        var parts = [];
        if (row.dataset.rowSource === 'article') parts.push(row.dataset.rowDescription);
        else {
            ['group','date','updated','version'].forEach(function (key) { var field = row.querySelector('[name$="[' + key + ']"]'); if (field && field.value.trim()) parts.push(field.value.trim()); });
            var url = row.querySelector('[name$="[url]"]');
            if (url && url.value.trim()) { try { parts.push(new URL(url.value, location.href).hostname); } catch (ignore) {} }
            var state = row.querySelector('select[name$="[status]"]'); if (state && state.selectedOptions.length) parts.push(state.selectedOptions[0].textContent);
        }
        var hidden = row.querySelector('input[type=checkbox][name$="[hidden]"]'); if (hidden && hidden.checked) parts.push('已隐藏');
        row.querySelector('[data-row-summary]').textContent = parts.join(' · ') || '点击展开编辑';
        var featured = row.querySelector('input[type=checkbox][name$="[featured]"]');
        var badge = row.querySelector('[data-row-featured]');
        var gallery = row.closest('[data-repeater="gallery"]');
        badge.hidden = !featured || !featured.checked || !!gallery;
        if(gallery && featured) {
            var quick = row.querySelector('[data-quick-featured]');
            if(!quick){quick=document.createElement('button');quick.type='button';quick.setAttribute('data-quick-featured','');badge.after(quick);}
            quick.textContent=featured.checked?'★ 精选':'☆ 精选';quick.setAttribute('aria-pressed',String(featured.checked));quick.title='切换后点击“保存页面内容”生效';
        }
    }
    function refresh(repeater) {
        var rows = rowsOf(repeater), manual = 0;
        rows.forEach(function (row, index) {
            row.querySelector('[data-move="up"]').disabled = index === 0;
            row.querySelector('[data-move="down"]').disabled = index === rows.length - 1;
            if (row.dataset.rowSource !== 'article') {
                row.querySelectorAll('[name]').forEach(function (field) { field.name = field.name.replace(/\[(?:\d+|__INDEX__)\](?=\[)/, '[' + manual + ']'); });
                manual++;
            }
            var order = row.querySelector('[data-gallery-order]'); if (order) order.value = String(index);
            summarize(row,index);
        });
        repeater.querySelector('[data-row-count]').textContent = manual + ' / ' + repeater.dataset.limit + (repeater.dataset.repeater === 'gallery' ? ' 张手动照片' : '') + (rows.length > manual ? ' · ' + (rows.length-manual) + ' 篇摄影文章' : '');
        repeater.querySelector('[data-add]').disabled = manual >= Number(repeater.dataset.limit);
        repeater.querySelectorAll('[data-rows-expand],[data-rows-collapse]').forEach(function (button) { button.disabled = !rows.length; });
    }
    form.querySelectorAll('[data-repeater]').forEach(function (repeater) {
        var hasError = !!document.querySelector('.nb-notice.error');
        rowsOf(repeater).forEach(function (row) { setOpen(row, hasError); }); refresh(repeater);
        repeater.addEventListener('input', function () { refresh(repeater); });
        repeater.addEventListener('change', function () { refresh(repeater); });
        repeater.addEventListener('click', function (event) {
            var button = event.target.closest('button'); if (!button) return;
            if (button.hasAttribute('data-rows-expand') || button.hasAttribute('data-rows-collapse')) { rowsOf(repeater).forEach(function (row) { setOpen(row, button.hasAttribute('data-rows-expand')); }); return; }
            var container = repeater.querySelector('[data-rows]');
            if (button.hasAttribute('data-add')) {
                if (rowsOf(repeater).filter(function (row) { return row.dataset.rowSource !== 'article'; }).length >= Number(repeater.dataset.limit)) return;
                container.appendChild(repeater.querySelector('template').content.cloneNode(true)); refresh(repeater);
                setOpen(container.lastElementChild,true); container.lastElementChild.querySelector('input:not([type=hidden]),textarea,select').focus();
            } else {
                var row = button.closest('[data-row]'); if (!row) return;
                if(button.hasAttribute('data-quick-featured')){var featured=row.querySelector('input[type=checkbox][name$="[featured]"]');featured.checked=!featured.checked;featured.dispatchEvent(new Event('change',{bubbles:true}));return;}
                if (button.hasAttribute('data-row-toggle')) { setOpen(row, row.classList.contains('is-collapsed')); return; }
                if (button.hasAttribute('data-remove')) { row.remove(); repeater.querySelector('[data-add]').focus(); }
                else if (button.dataset.move === 'up' && row.previousElementSibling) container.insertBefore(row,row.previousElementSibling);
                else if (button.dataset.move === 'down' && row.nextElementSibling) container.insertBefore(row.nextElementSibling,row);
                refresh(repeater);
            }
        });
    });
    // Keep every panel in the same form: switching tabs must retain unsaved values.
    var tabList = form.querySelector('.nb-tabs');
    var tabs = Array.from(tabList.querySelectorAll('a'));
    var panels = Array.from(form.querySelectorAll('[data-tab-panel]'));
    var activeField = form.querySelector('[name="nb_active_tab"]');
    var tabKey = 'NuliBlog-showcase-admin-tab';
    function findTab(id) { return tabs.find(function (tab) { return tab.hash === '#' + id; }); }
    function activate(id, focus, save) {
        var selected = findTab(id);
        if (!selected) return false;
        tabs.forEach(function (tab) {
            var active = tab === selected;
            tab.setAttribute('aria-selected', String(active));
            tab.tabIndex = active ? 0 : -1;
        });
        panels.forEach(function (panel) { panel.hidden = panel.id !== id; });
        activeField.value = id;
        if (save) {
            try { localStorage.setItem(tabKey, id); } catch (ignore) {}
            try { history.replaceState(null, '', '#' + id); } catch (ignore) {}
        }
        if (focus) selected.focus();
        return true;
    }
    tabList.setAttribute('role', 'tablist');
    tabs.forEach(function (tab, index) {
        var id = tab.hash.slice(1), panel = document.getElementById(id);
        tab.id = 'nb-tab-' + id;
        tab.setAttribute('role', 'tab');
        tab.setAttribute('aria-controls', id);
        panel.setAttribute('role', 'tabpanel');
        panel.setAttribute('aria-labelledby', tab.id);
        panel.tabIndex = 0;
        tab.addEventListener('click', function (event) { event.preventDefault(); activate(id, false, true); });
        tab.addEventListener('keydown', function (event) {
            var next;
            if (event.key === 'ArrowRight') next = (index + 1) % tabs.length;
            else if (event.key === 'ArrowLeft') next = (index + tabs.length - 1) % tabs.length;
            else if (event.key === 'Home') next = 0;
            else if (event.key === 'End') next = tabs.length - 1;
            else return;
            event.preventDefault(); activate(tabs[next].hash.slice(1), true, true);
        });
    });
    var remembered = '';
    try { remembered = localStorage.getItem(tabKey) || ''; } catch (ignore) {}
    var initial = activeField.value || location.hash.slice(1) || remembered;
    if (!activate(initial, false, false)) activate(tabs[0].hash.slice(1), false, false);
    window.addEventListener('hashchange', function () { activate(location.hash.slice(1), false, true); });
    // Browser validation must reveal fields even when they belong to another tab.
    form.addEventListener('invalid', function (event) {
        var panel = event.target.closest('[data-tab-panel]');
        if (panel) activate(panel.id, false, true);
        var row = event.target.closest('[data-row]'); if (row) setOpen(row,true);
    }, true);
    var saveBar = form.querySelector('.nb-save');
    var submitting = false;
    var baseline;
    var pending;
    function snapshot() {
        return JSON.stringify(Array.from(new FormData(form)).filter(function (field) {
            return field[0].indexOf('showcase[') === 0;
        }));
    }
    function updateSaveBar() {
        if (submitting || baseline === undefined) return;
        saveBar.hidden = !saveBar.hasAttribute('data-save-retry') && snapshot() === baseline;
    }
    function scheduleUpdate() {
        clearTimeout(pending);
        pending = setTimeout(updateSaveBar, 0);
    }
    // The other deferred editors initialize and renumber their fields first.
    document.addEventListener('DOMContentLoaded', function () {
        baseline = snapshot();
        updateSaveBar();
        new MutationObserver(scheduleUpdate).observe(form, {
            childList: true, subtree: true, attributes: true,
            attributeFilter: ['name', 'value']
        });
    }, {once:true});
    form.addEventListener('input', scheduleUpdate);
    form.addEventListener('change', scheduleUpdate);
    form.addEventListener('click', scheduleUpdate);
    window.addEventListener('beforeunload', function (event) {
        if (!submitting && baseline !== undefined && (saveBar.hasAttribute('data-save-retry') || snapshot() !== baseline)) {
            event.preventDefault();
            event.returnValue = '';
        }
    });
    form.addEventListener('submit', function () {
        form.querySelectorAll('[data-repeater]').forEach(refresh);
        submitting = true;
        status.textContent = '正在保存…';
    });
})();
