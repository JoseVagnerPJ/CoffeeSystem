(() => {
    const menu = document.getElementById('listColumnMenu');
    const title = document.getElementById('listColumnTitle');
    const searchValues = document.getElementById('listColumnSearch');
    const options = document.getElementById('listColumnOptions');
    const selectAll = document.getElementById('listColumnSelectAll');
    const advancedModal = document.getElementById('listAdvancedFilters');
    const advancedFields = document.getElementById('listAdvancedFields');
    const tables = document.querySelectorAll('table[data-list-table]');
    if (!tables.length) return;

    const collator = new Intl.Collator(document.documentElement.lang, { numeric: true, sensitivity: 'base' });
    const valueList = new Intl.ListFormat(document.documentElement.lang, { type: 'disjunction' });
    const states = new Map();
    let opened;
    let advancedState;

    function text(value) {
        return value.replace(/\s+/g, ' ').trim();
    }

    function normalize(value) {
        return text(value).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase();
    }

    function cellData(cell) {
        const label = text(cell.dataset.listText ?? cell.textContent);
        const values = cell.dataset.listValues ? JSON.parse(cell.dataset.listValues) : [label];
        const rawOrder = cell.dataset.sortValue;
        const order = rawOrder ? (Number.isFinite(Number(rawOrder)) ? Number(rawOrder) : rawOrder) : null;
        return { label, values: values.length ? values : [''], order };
    }

    function toggleRow(row, visible) {
        row.toggleAttribute('data-list-hidden', !visible);
    }

    function compare(left, right, direction) {
        const a = left.order ?? left.label;
        const b = right.order ?? right.label;
        if (a === '' || b === '') return Number(a === '') - Number(b === '');
        const order = typeof a === 'number' && typeof b === 'number' ? a - b : collator.compare(a, b);
        return direction === 'ascending' ? order : -order;
    }

    function updateReportFilters(state) {
        const summary = state.filterSummary;
        if (!summary) return;

        const list = summary.querySelector('dl');
        list.querySelectorAll('[data-list-client-filter]').forEach(item => item.remove());

        const entries = [];
        if (state.query) entries.push([summary.dataset.searchLabel, text(state.search.value)]);
        for (const column of state.columns) {
            const selected = state.filters.get(column.index);
            if (!selected) continue;

            const label = summary.dataset.columnLabel.replace(':column', () => column.label);
            const values = Array.from(selected, value => value || menu.dataset.emptyValue);
            entries.push([label, values.length ? valueList.format(values) : summary.dataset.noSelection]);
        }
        for (const [label, value] of entries) {
            const entry = document.createElement('div');
            entry.setAttribute('data-list-client-filter', '');
            const term = document.createElement('dt');
            term.textContent = label;
            const description = document.createElement('dd');
            description.textContent = value;
            entry.append(term, description);
            list.append(entry);
        }
        summary.hidden = !list.childElementCount;
    }

    function apply(state, reorder = false) {
        const { rows, columns, body, filters, advanced, sort, report } = state;
        const ordered = sort && reorder
            ? [...rows].sort((a, b) => compare(a.cells[sort.index], b.cells[sort.index], sort.direction) || a.position - b.position)
            : rows;
        const pageRows = document.createDocumentFragment();
        const reportRows = document.createDocumentFragment();
        const selectedValues = Array.from(filters);
        const advancedTerms = Array.from(advanced, ([index, query]) => [index, normalize(query)]);
        let matches = 0;

        for (const row of ordered) {
            const visible = (!state.query || row.search.includes(state.query))
                && selectedValues.every(([index, values]) => row.cells[index].values.some(value => values.has(value)))
                && advancedTerms.every(([index, query]) => row.cells[index].search.includes(query));
            matches += Number(visible);
            for (const item of row.elements) toggleRow(item, visible);
            if (row.report) toggleRow(row.report, visible);
            if (reorder) {
                pageRows.append(...row.elements);
                if (row.report) reportRows.append(row.report);
            }
        }

        if (reorder) {
            body.insertBefore(pageRows, state.noMatches);
            if (report) report.append(reportRows);
        }
        toggleRow(state.noMatches, rows.length > 0 && matches === 0);
        for (const column of columns) {
            const sorted = sort?.index === column.index;
            const filtered = filters.has(column.index) || advanced.has(column.index);
            column.button.toggleAttribute('data-list-active', sorted || filtered);
            column.icon.className = filtered ? 'bi bi-funnel-fill' : (sorted
                ? 'bi ' + (sort.direction === 'ascending' ? 'bi-arrow-up' : 'bi-arrow-down') : 'bi bi-chevron-down');
            if (sorted) column.heading.setAttribute('aria-sort', sort.direction);
            else column.heading.removeAttribute('aria-sort');
        }
        if (state.reset) state.reset.hidden = !(filters.size || advanced.size || sort || state.query);
        updateReportFilters(state);
    }

    function closeMenu(restoreFocus = false) {
        if (!opened) return;
        opened.column.button.setAttribute('aria-expanded', 'false');
        if (restoreFocus) opened.column.button.focus();
        menu.hidden = true;
        opened = null;
    }

    function positionMenu() {
        if (!opened) return;
        const anchor = opened.column.button.getBoundingClientRect();
        const height = menu.offsetHeight;
        const preferredTop = anchor.bottom + height + 6 <= innerHeight ? anchor.bottom + 4 : anchor.top - height - 4;
        menu.style.left = Math.max(8, Math.min(anchor.right - menu.offsetWidth, innerWidth - menu.offsetWidth - 8)) + 'px';
        menu.style.top = Math.max(8, Math.min(preferredTop, innerHeight - height - 8)) + 'px';
    }

    function visibleChoices() {
        return Array.from(options.querySelectorAll('label:not([hidden]) input'));
    }

    function updateSelectAll() {
        const choices = visibleChoices();
        const checked = choices.filter(choice => choice.checked).length;
        selectAll.disabled = choices.length === 0;
        selectAll.checked = choices.length > 0 && checked === choices.length;
        selectAll.indeterminate = checked > 0 && checked < choices.length;
    }

    function openMenu(state, column) {
        if (opened?.column === column) {
            closeMenu();
            return;
        }
        closeMenu();
        opened = { state, column };
        title.textContent = column.label;
        column.button.setAttribute('aria-expanded', 'true');
        searchValues.value = '';
        options.replaceChildren();

        const selected = state.filters.get(column.index);
        const choices = new Map();
        for (const row of state.rows) {
            const cell = row.cells[column.index];
            for (const value of cell.values) choices.set(value, { label: value, order: cell.order });
        }
        for (const [value] of [...choices].sort((a, b) => compare(a[1], b[1], 'ascending'))) {
            const label = document.createElement('label');
            label.className = 'list-column-option';
            const checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.className = 'form-check-input';
            checkbox.value = value;
            checkbox.checked = !selected || selected.has(value);
            const name = document.createElement('span');
            name.textContent = value || menu.dataset.emptyValue;
            label.append(checkbox, name);
            options.append(label);
        }
        menu.hidden = false;
        updateSelectAll();
        positionMenu();
        searchValues.focus({ preventScroll: true });
    }

    for (const table of tables) {
        const body = table.tBodies[0];
        const headings = Array.from(table.tHead.rows[0].cells);
        const rowElements = Array.from(body.rows);
        const report = table.dataset.listReport ? document.getElementById(table.dataset.listReport) : null;
        const reportRows = new Map(Array.from(report?.querySelectorAll('[data-list-report-row]') ?? [])
            .map(row => [row.dataset.listReportRow, row]));
        const details = new Map(rowElements.filter(row => row.hasAttribute('data-list-detail'))
            .map(row => [row.dataset.listDetail, row]));
        const rows = rowElements.filter(row => row.cells.length === headings.length && !row.hasAttribute('data-list-detail'))
            .map((row, position) => {
                const cells = Array.from(row.cells, cellData);
                cells.forEach(cell => { cell.search = normalize(cell.label + ' ' + cell.values.join(' ')); });
                return {
                    position, cells,
                    elements: [row, details.get(row.dataset.listRow)].filter(Boolean),
                    report: reportRows.get(row.dataset.listRow),
                    search: cells.filter((cell, index) => !headings[index].hasAttribute('data-list-skip')).map(cell => cell.search).join(' '),
                };
            });

        const noMatches = body.insertRow();
        const message = noMatches.insertCell();
        message.colSpan = headings.length;
        message.className = 'py-4 text-center text-muted';
        message.textContent = menu.dataset.noMatches;
        toggleRow(noMatches, false);

        const search = document.querySelector('[data-list-search="' + table.id + '"]');
        const linkedSearch = document.querySelector('[data-list-linked-search="' + table.id + '"]');
        const reset = document.querySelector('[data-list-reset="' + table.id + '"]');
        const filterSummary = document.querySelector('[data-list-report-filters="' + table.id + '"]');
        const state = { rows, body, report, noMatches, reset, search, filterSummary, filters: new Map(), advanced: new Map(), sort: null, query: '' };
        state.columns = headings.flatMap((heading, index) => {
            const label = text(heading.textContent);
            if (!label || heading.hasAttribute('data-list-skip')) return [];
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'list-column-toggle no-print';
            button.title = menu.dataset.columnLabel.replace(':column', label);
            button.setAttribute('aria-label', button.title);
            button.setAttribute('aria-haspopup', 'dialog');
            button.setAttribute('aria-controls', menu.id);
            button.setAttribute('aria-expanded', 'false');
            const icon = document.createElement('i');
            icon.className = 'bi bi-chevron-down';
            icon.setAttribute('aria-hidden', 'true');
            button.append(icon);
            heading.append(button);
            const column = { index, label, heading, button, icon };
            button.addEventListener('click', () => openMenu(state, column));
            return [column];
        });
        states.set(table.id, state);
        if (search?.value) {
            state.query = normalize(search.value);
            apply(state);
        }

        search?.addEventListener('input', () => {
            state.query = normalize(search.value);
            if (linkedSearch) linkedSearch.value = search.value;
            apply(state);
        });
        reset?.addEventListener('click', () => {
            state.filters.clear();
            state.advanced.clear();
            state.sort = null;
            state.query = '';
            if (search) {
                search.value = '';
                if (linkedSearch) linkedSearch.value = '';
                search.focus();
            } else {
                state.columns[0]?.button.focus();
            }
            apply(state, true);
        });
    }

    searchValues.addEventListener('input', () => {
        const query = normalize(searchValues.value);
        for (const label of options.querySelectorAll('label')) label.hidden = !normalize(label.textContent).includes(query);
        updateSelectAll();
        positionMenu();
    });
    options.addEventListener('change', updateSelectAll);
    selectAll.addEventListener('change', () => {
        for (const checkbox of visibleChoices()) checkbox.checked = selectAll.checked;
    });
    document.getElementById('listColumnApply').addEventListener('click', () => {
        const { state, column } = opened;
        const choices = Array.from(options.querySelectorAll('input'));
        const selected = choices.filter(choice => choice.checked);
        if (selected.length === choices.length) state.filters.delete(column.index);
        else state.filters.set(column.index, new Set(selected.map(choice => choice.value)));
        apply(state);
        closeMenu(true);
    });
    document.getElementById('listColumnClear').addEventListener('click', () => {
        const { state, column } = opened;
        state.filters.delete(column.index);
        state.advanced.delete(column.index);
        const sorted = state.sort?.index === column.index;
        if (sorted) state.sort = null;
        apply(state, sorted);
        closeMenu(true);
    });
    for (const button of menu.querySelectorAll('[data-list-sort]')) {
        button.addEventListener('click', () => {
            const { state, column } = opened;
            state.sort = { index: column.index, direction: button.dataset.listSort };
            apply(state, true);
            closeMenu(true);
        });
    }
    document.addEventListener('click', event => {
        if (opened && !event.target.closest('.list-column-toggle') && !menu.contains(event.target)) closeMenu();
    });
    document.addEventListener('keydown', event => {
        if (opened && event.key === 'Escape') {
            event.stopPropagation();
            closeMenu(true);
        }
    }, true);
    window.addEventListener('resize', positionMenu);
    document.addEventListener('scroll', event => {
        if (!menu.contains(event.target)) positionMenu();
    }, true);

    advancedModal.addEventListener('show.bs.modal', event => {
        advancedState = states.get(event.relatedTarget?.dataset.listAdvanced);
        if (!advancedState) {
            event.preventDefault();
            return;
        }
        advancedFields.replaceChildren();
        for (const column of advancedState.columns) {
            const label = document.createElement('label');
            label.className = 'd-block mb-3';
            const name = document.createElement('span');
            name.className = 'form-label d-block';
            name.textContent = column.label;
            const input = document.createElement('input');
            input.name = column.index;
            input.className = 'form-control';
            input.value = advancedState.advanced.get(column.index) ?? '';
            label.append(name, input);
            advancedFields.append(label);
        }
    });
    advancedModal.querySelector('form').addEventListener('submit', event => {
        event.preventDefault();
        advancedState.advanced.clear();
        for (const [index, value] of new FormData(event.target)) {
            if (value.trim()) advancedState.advanced.set(Number(index), value.trim());
        }
        apply(advancedState);
        bootstrap.Modal.getInstance(advancedModal).hide();
    });
    document.getElementById('listAdvancedClear').addEventListener('click', () => {
        for (const input of advancedFields.querySelectorAll('input')) input.value = '';
    });
})();
