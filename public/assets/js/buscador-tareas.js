(() => {
    const board = document.getElementById('kanbanBoard');
    const input = document.getElementById('taskSearch');
    if (!board || !input) return;

    const clearBtn = document.getElementById('taskSearchClear');
    const summary = document.getElementById('searchSummary');
    const cards = Array.from(board.querySelectorAll('.task-card'));

    // Sin tildes ni mayúsculas: "revision" encuentra "Revisión".
    const normalize = text => text.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
    const haystacks = new Map(cards.map(card => [card, normalize(card.dataset.search || '')]));

    const updateColumnCounts = () => {
        board.querySelectorAll('.kanban-column').forEach(col => {
            col.querySelector('.column-count').textContent = col.querySelectorAll('.task-card:not(.is-filtered-out):not(.is-search-out)').length;
        });
    };

    const writeUrl = value => {
        const q = new URLSearchParams(window.location.search);
        q.delete('buscar');
        q.delete('creada');
        if (value) q.set('buscar', value);
        const qs = q.toString();
        history.replaceState(null, '', window.location.pathname + (qs ? '?' + qs : ''));
    };

    const apply = () => {
        const raw = input.value.trim();
        const words = normalize(raw).split(/\s+/).filter(Boolean);
        let found = 0;
        cards.forEach(card => {
            const text = haystacks.get(card);
            const match = words.every(word => text.includes(word)); // todas las palabras deben aparecer
            card.classList.toggle('is-search-out', !match);
            if (match) found++;
        });
        board.classList.toggle('is-searching', words.length > 0);
        clearBtn.hidden = raw === '';
        summary.textContent = words.length ? (found === 1 ? '1 tarea coincide con' : `${found} tareas coinciden con`) + ` «${raw}»` : '';
        updateColumnCounts();
        writeUrl(raw);
    };

    input.addEventListener('input', apply);
    input.addEventListener('keydown', event => {
        if (event.key === 'Escape') { input.value = ''; apply(); }
    });
    clearBtn.addEventListener('click', () => { input.value = ''; apply(); input.focus(); });

    // Los filtros de fecha recalculan los contadores por su cuenta; se vuelve a calcular después de ellos.
    document.getElementById('dateFilter')?.addEventListener('click', () => setTimeout(updateColumnCounts, 0));
    document.getElementById('dateFilter')?.addEventListener('change', () => setTimeout(updateColumnCounts, 0));

    input.value = new URLSearchParams(window.location.search).get('buscar') || '';
    apply();
})();
