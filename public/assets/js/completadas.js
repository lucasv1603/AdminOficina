(() => {
    const table = document.getElementById('doneTable');
    const input = document.getElementById('doneSearch');
    if (!table || !input) return;
    const rows = Array.from(table.querySelectorAll('tbody tr'));
    const summary = document.getElementById('doneSummary');
    const normalize = t => t.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
    const hay = new Map(rows.map(r => [r, normalize(r.dataset.search || '')]));
    const apply = () => {
        const words = normalize(input.value).split(/\s+/).filter(Boolean);
        let n = 0;
        rows.forEach(r => { const ok = words.every(w => hay.get(r).includes(w)); r.classList.toggle('is-hidden', !ok); if (ok) n++; });
        summary.textContent = words.length ? `${n} de ${rows.length} tareas coinciden` : `${rows.length} tareas completadas`;
    };
    input.addEventListener('input', apply);

    table.addEventListener('click', async e => {
        const btn = e.target.closest('.reopen-btn');
        if (!btn) return;
        if (!confirm('¿Reabrir esta tarea? Volverá a «Pendiente» en el tablero.')) return;
        const row = btn.closest('tr');
        btn.disabled = true;
        try {
            const res = await fetch(table.dataset.statusUrl, {
                method: 'POST', credentials: 'same-origin',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8', 'X-Requested-With': 'XMLHttpRequest' },
                body: new URLSearchParams({ _csrf: table.dataset.csrf, task_id: row.dataset.id, status: 'pending' }).toString()
            });
            const data = await res.json();
            if (!res.ok || !data.ok) throw new Error(data.message || 'No se pudo reabrir.');
            row.remove(); rows.splice(rows.indexOf(row), 1); apply();
        } catch (err) { btn.disabled = false; alert(err.message); }
    });
    apply();
})();
