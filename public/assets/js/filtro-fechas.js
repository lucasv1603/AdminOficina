(() => {
    const bar = document.getElementById('dateFilter');
    const board = document.getElementById('kanbanBoard');
    if (!bar || !board) return;

    const basisSelect = document.getElementById('filterBasis');
    const monthSelect = document.getElementById('filterMonth');
    const dayPicker = document.getElementById('dayPicker');
    const dayChips = document.getElementById('dayChips');
    const btnThisMonth = document.getElementById('filterThisMonth');
    const btnToday = document.getElementById('filterToday');
    const btnClear = document.getElementById('filterClear');
    const summary = document.getElementById('filterSummary');

    const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    const BASES = { due: 'vencimiento', created: 'creacion' };          // valor interno → valor en la URL
    const BASES_INV = { vencimiento: 'due', creacion: 'created' };
    const dateAttr = { due: 'due', created: 'created' };
    const cards = Array.from(board.querySelectorAll('.task-card'));

    const pad = n => String(n).padStart(2, '0');
    const today = (() => { const d = new Date(); return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`; })();
    const currentMonth = today.slice(0, 7);
    const monthLabel = ym => { const [y, m] = ym.split('-'); return `${MESES[Number(m) - 1]} ${y}`; };
    const dateOf = (card, basis) => card.dataset[dateAttr[basis]] || '';

    const state = { basis: 'due', month: '', days: new Set() };

    // ---------- URL (?base=vencimiento&mes=2026-11&dias=3,5) ----------
    const readUrl = () => {
        const q = new URLSearchParams(window.location.search);
        if (BASES_INV[q.get('base')]) state.basis = BASES_INV[q.get('base')];
        const mes = q.get('mes') || '';
        if (/^\d{4}-(0[1-9]|1[0-2])$/.test(mes)) {
            state.month = mes;
            (q.get('dias') || '').split(',').forEach(d => {
                const n = Number(d);
                if (Number.isInteger(n) && n >= 1 && n <= 31) state.days.add(n);
            });
        }
    };
    const writeUrl = () => {
        const q = new URLSearchParams(window.location.search);
        ['base', 'mes', 'dias'].forEach(k => q.delete(k));
        q.delete('creada'); // aviso de "tarea creada": no debe quedarse pegado a la URL
        if (state.month) {
            if (state.basis !== 'due') q.set('base', BASES[state.basis]);
            q.set('mes', state.month);
            if (state.days.size) q.set('dias', Array.from(state.days).sort((a, b) => a - b).join(','));
        }
        const qs = q.toString();
        history.replaceState(null, '', window.location.pathname + (qs ? '?' + qs : ''));
    };

    // ---------- selector de meses ----------
    const buildMonthOptions = () => {
        const months = new Set([currentMonth]);
        cards.forEach(c => { const d = dateOf(c, state.basis); if (d) months.add(d.slice(0, 7)); });
        if (state.month) months.add(state.month);
        monthSelect.length = 1; // conserva "Todos los meses"
        Array.from(months).sort().forEach(ym => {
            const count = cards.filter(c => dateOf(c, state.basis).startsWith(ym)).length;
            const opt = new Option(`${monthLabel(ym)} (${count})`, ym);
            monthSelect.add(opt);
        });
        monthSelect.value = state.month;
    };

    // ---------- chips de días ----------
    const buildDayChips = () => {
        dayChips.textContent = '';
        if (!state.month) { dayPicker.hidden = true; return; }
        dayPicker.hidden = false;
        const [y, m] = state.month.split('-').map(Number);
        const total = new Date(y, m, 0).getDate();
        const counts = {};
        cards.forEach(c => {
            const d = dateOf(c, state.basis);
            if (d.startsWith(state.month)) { const n = Number(d.slice(8, 10)); counts[n] = (counts[n] || 0) + 1; }
        });
        state.days.forEach(d => { if (d > total) state.days.delete(d); });
        for (let day = 1; day <= total; day++) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'day-chip' + (counts[day] ? ' has-tasks' : '');
            btn.dataset.day = String(day);
            btn.setAttribute('aria-pressed', state.days.has(day) ? 'true' : 'false');
            btn.title = counts[day] ? `${counts[day]} tarea(s)` : 'Sin tareas';
            const label = document.createElement('span');
            label.textContent = String(day);
            btn.appendChild(label);
            if (counts[day]) {
                const badge = document.createElement('em');
                badge.textContent = String(counts[day]);
                btn.appendChild(badge);
            }
            dayChips.appendChild(btn);
        }
    };

    // ---------- aplicar filtro ----------
    const updateColumnCounts = () => {
        board.querySelectorAll('.kanban-column').forEach(col => {
            col.querySelector('.column-count').textContent = col.querySelectorAll('.task-card:not(.is-filtered-out):not(.is-search-out)').length;
        });
    };

    const apply = () => {
        const active = !!state.month;
        let shown = 0, undated = 0;
        cards.forEach(card => {
            const d = dateOf(card, state.basis);
            let visible = true;
            if (active) {
                if (!d) { visible = false; undated++; }
                else visible = d.startsWith(state.month) && (state.days.size === 0 || state.days.has(Number(d.slice(8, 10))));
            }
            card.classList.toggle('is-filtered-out', !visible);
            if (visible) shown++;
        });
        board.classList.toggle('is-filtered', active);
        btnClear.hidden = !active;
        if (active) {
            let text = `Mostrando ${shown} de ${cards.length} tareas`;
            if (undated && state.basis === 'due') text += ` · ${undated} sin fecha de vencimiento no se muestran`;
            summary.textContent = text;
        } else {
            summary.textContent = '';
        }
        dayChips.querySelectorAll('.day-chip').forEach(b => b.setAttribute('aria-pressed', state.days.has(Number(b.dataset.day)) ? 'true' : 'false'));
        updateColumnCounts();
        writeUrl();
    };

    const refreshAll = () => { buildMonthOptions(); buildDayChips(); apply(); };

    // ---------- eventos ----------
    basisSelect.addEventListener('change', () => {
        state.basis = basisSelect.value;
        // si el mes elegido ya no tiene tareas con esta base, igualmente se conserva (aparece en la lista)
        refreshAll();
    });
    monthSelect.addEventListener('change', () => {
        state.month = monthSelect.value;
        state.days.clear();
        buildDayChips();
        apply();
    });
    dayChips.addEventListener('click', event => {
        const btn = event.target.closest('.day-chip');
        if (!btn) return;
        const day = Number(btn.dataset.day);
        state.days.has(day) ? state.days.delete(day) : state.days.add(day);
        apply();
    });
    btnThisMonth.addEventListener('click', () => {
        state.month = currentMonth; state.days.clear(); refreshAll();
    });
    btnToday.addEventListener('click', () => {
        state.month = currentMonth; state.days = new Set([Number(today.slice(8, 10))]); refreshAll();
    });
    btnClear.addEventListener('click', () => {
        state.month = ''; state.days.clear(); refreshAll();
    });

    // ---------- inicio ----------
    readUrl();
    basisSelect.value = state.basis;
    refreshAll();
})();
