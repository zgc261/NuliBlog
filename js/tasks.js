document.querySelectorAll('[data-task-timeline]').forEach(timeline => {
    const button = timeline.querySelector('[data-task-order]');
    const container = timeline.querySelector('[data-task-months]');
    const months = Array.from(container.children);
    const dated = months.filter(month => month.dataset.taskMonth);
    if (dated.reduce((count, month) => count + month.querySelectorAll('li[data-task-date]').length, 0) < 2) return;
    const records = new Map(dated.map(month => [month, Array.from(month.querySelector('ol').children)]));
    let chronological = false;
    button.hidden = false;
    button.addEventListener('click', () => {
        chronological = !chronological;
        (chronological ? dated.slice().reverse() : dated).forEach(month => {
            const items = records.get(month).slice();
            if (chronological) items.sort((a,b) => a.dataset.taskDate.localeCompare(b.dataset.taskDate));
            month.querySelector('ol').append(...items);
            container.append(month);
        });
        months.filter(month => !month.dataset.taskMonth).forEach(month => container.append(month));
        button.textContent = chronological ? '最新在前' : '从头看';
    });
});
