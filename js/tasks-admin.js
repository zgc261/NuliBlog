(() => {
    const admin = document.querySelector('[data-task-admin]');
    if (!admin) return;
    const rows = admin.querySelector('[data-task-rows]');
    const status = admin.querySelector('[data-task-admin-status]');
    function clone(container, selector) {
        return container.querySelector(selector).content.cloneNode(true);
    }
    function refresh() {
        Array.from(rows.children).forEach((row, index) => {
            const page = row.querySelector('select[name$="[page_id]"]');
            row.querySelector('[data-task-label]').textContent = page.selectedOptions[0].textContent;
            const records = row.querySelector('[data-task-records]');
            const state = row.querySelector('select[name$="[status]"]');
            row.querySelector('[data-task-summary]').textContent =
                state.selectedOptions[0].textContent + ' · ' + records.children.length + ' 条记录';
            Array.from(records.children).forEach((record, position) => {
                const date = record.querySelector('[name$="[date]"]').value;
                const title = record.querySelector('[name$="[title]"]').value.trim();
                record.querySelector('[data-task-label]').textContent = [date, title].filter(Boolean).join(' · ') || '新记录';
                record.querySelectorAll('[name]').forEach(field => {
                    field.name = field.name.replace(/\[items\]\[[^\]]+\]/, '[items][' + position + ']');
                });
            });
            row.querySelectorAll('[name]').forEach(field => {
                field.name = field.name.replace(/^showcase\[tasks\]\[[^\]]+\]/, 'showcase[tasks][' + index + ']');
            });
        });
    }
    admin.addEventListener('input', refresh);
    admin.addEventListener('change', refresh);
    admin.addEventListener('click', event => {
        const button = event.target.closest('button');
        if (!button) return;
        const row = button.closest('[data-task-row]');
        status.textContent = '';
        if (button.hasAttribute('data-task-new')) {
            if (rows.children.length >= 30) { status.textContent = '最多添加 30 个任务。'; return; }
            rows.append(clone(admin, '[data-task-template]'));
            rows.lastElementChild.querySelector('select').focus();
        } else if (button.hasAttribute('data-task-remove')) {
            const record = button.closest('[data-task-record]');
            (record || row).remove();
        } else if (row) {
            const records = row.querySelector('[data-task-records]');
            if (button.hasAttribute('data-task-fold')) {
                records.querySelectorAll('details').forEach(item => { item.open = false; });
            } else if (button.hasAttribute('data-task-add') || button.hasAttribute('data-task-import')) {
                const importing = button.hasAttribute('data-task-import');
                const fragment = clone(row, importing ? '[data-task-legacy-template]' : '[data-task-record-template]');
                if (records.children.length + fragment.children.length > 150) { status.textContent = '每个任务最多添加 150 条记录。'; return; }
                records.append(fragment);
                if (importing) {
                    button.disabled = true;
                    status.textContent = '旧记录已复制，保存页面内容后生效。';
                } else records.lastElementChild.querySelector('input').focus();
            }
        }
        refresh();
    });
    admin.closest('form').addEventListener('submit', refresh, true);
    refresh();
})();
