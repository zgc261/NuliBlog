(function () {
    'use strict';
    document.querySelectorAll('.nb-publish-calendar').forEach(function (root) {
        var records = JSON.parse(root.querySelector('.nb-calendar-data').textContent);
        var yearSelect = root.querySelector('[data-calendar-year]');
        var typeSelect = root.querySelector('[data-calendar-type]');
        var chart = root.querySelector('.nb-calendar-chart');
        var details = root.querySelector('.nb-calendar-details');
        var current = Number(root.dataset.currentYear);
        var years = Array.from(new Set([current].concat(records.map(function (item) {
            return Number(item.date.slice(0, 4));
        })))).sort(function (a, b) { return b - a; });
        years.forEach(function (year) {
            var option = document.createElement('option');
            option.value = String(year);
            option.textContent = year + '年';
            yearSelect.appendChild(option);
        });
        yearSelect.value = String(current);
        var selected = null;
        function dateKey(date) {
            return date.getUTCFullYear() + '-' + String(date.getUTCMonth() + 1).padStart(2, '0') + '-' + String(date.getUTCDate()).padStart(2, '0');
        }
        function render() {
            var year = Number(yearSelect.value), type = typeSelect.value;
            var days = new Map(), articleCount = 0, pageCount = 0;
            records.forEach(function (item) {
                if (Number(item.date.slice(0, 4)) !== year || (type !== 'all' && item.type !== type)) return;
                if (!days.has(item.date)) days.set(item.date, []);
                days.get(item.date).push(item);
                if (item.type === 'page') pageCount++; else articleCount++;
            });
            root.querySelector('.nb-calendar-summary').textContent = year + '年 · ' + articleCount + ' 篇文章 · ' + pageCount + ' 个页面 · ' + days.size + ' 个发布日';
            chart.replaceChildren();
            details.hidden = true;
            selected = null;
            var first = new Date(Date.UTC(year, 0, 1));
            var last = new Date(Date.UTC(year, 11, 31));
            var start = new Date(first);
            start.setUTCDate(start.getUTCDate() - start.getUTCDay());
            var columns = Math.ceil(((last - start) / 86400000 + 1) / 7);
            chart.style.setProperty('--nb-calendar-weeks', columns);
            var axis = document.createElement('div');
            axis.className = 'nb-calendar-weekdays';
            ['', '一', '', '三', '', '五', ''].forEach(function (day) {
                var label = document.createElement('span');
                label.textContent = day;
                axis.appendChild(label);
            });
            chart.appendChild(axis);
            var months = document.createElement('div');
            months.className = 'nb-calendar-months';
            for (var month = 0; month < 12; month++) {
                var label = document.createElement('span');
                label.textContent = (month + 1) + '月';
                label.style.gridColumn = String(Math.floor((Date.UTC(year, month, 1) - start) / 86400000 / 7) + 1);
                months.appendChild(label);
            }
            chart.appendChild(months);
            var grid = document.createElement('div');
            grid.className = 'nb-calendar-days';
            for (var offset = 0; offset < columns * 7; offset++) {
                var date = new Date(start);
                date.setUTCDate(date.getUTCDate() + offset);
                var cell = document.createElement('button');
                cell.type = 'button';
                cell.className = 'nb-calendar-day';
                if (date.getUTCFullYear() !== year) {
                    cell.disabled = true;
                    cell.classList.add('nb-calendar-outside');
                } else {
                    var key = dateKey(date), entries = days.get(key) || [];
                    cell.dataset.date = key;
                    cell.dataset.level = String(Math.min(entries.length, 3));
                    cell.title = key + ' · ' + entries.length + ' 条发布';
                    cell.setAttribute('aria-label', cell.title);
                    cell.setAttribute('aria-pressed', 'false');
                    if (entries.length) {
                        cell.addEventListener('click', function (event) {
                            var button = event.currentTarget, key = button.dataset.date;
                            if (selected) selected.setAttribute('aria-pressed', 'false');
                            selected = button;
                            button.setAttribute('aria-pressed', 'true');
                            details.replaceChildren();
                            var heading = document.createElement('h3');
                            heading.textContent = key + ' 发布';
                            details.appendChild(heading);
                            var list = document.createElement('ul');
                            days.get(key).forEach(function (item) {
                                var row = document.createElement('li');
                                var label = document.createElement('span');
                                label.textContent = item.type === 'page' ? '页面' : '文章';
                                var link = document.createElement('a');
                                link.textContent = item.title;
                                link.href = item.url;
                                row.append(label, link);
                                list.appendChild(row);
                            });
                            details.appendChild(list);
                            details.hidden = false;
                        });
                    } else {
                        cell.disabled = true;
                    }
                }
                grid.appendChild(cell);
            }
            chart.appendChild(grid);
            var scroll = root.querySelector('.nb-calendar-scroll');
            if (year === current) {
                var week = Math.floor((Date.now() - start.getTime()) / 86400000 / 7);
                scroll.scrollLeft = Math.max(0, week * 15 - scroll.clientWidth + 70);
            } else scroll.scrollLeft = 0;
        }
        yearSelect.addEventListener('change', render);
        typeSelect.addEventListener('change', render);
        render();
    });
}());
