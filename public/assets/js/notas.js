(() => {
    const section = document.getElementById('notesBoard');
    const grid = document.getElementById('notesGrid');
    const composer = document.getElementById('noteComposer');
    if (!section || !grid || !composer) return;

    const COLORS = ['yellow', 'pink', 'blue', 'green', 'orange'];
    const COLOR_NAMES = { yellow: 'Amarillo', pink: 'Rosado', blue: 'Azul', green: 'Verde', orange: 'Naranjo' };
    const maxLength = Number(section.dataset.max) || 600;
    const counter = document.getElementById('notesCount');
    const toast = document.getElementById('boardToast');

    const showToast = (message, isError = false) => {
        if (!toast) return;
        toast.textContent = message;
        toast.classList.toggle('toast-error', isError);
        toast.classList.add('visible');
        window.clearTimeout(showToast.timer);
        showToast.timer = window.setTimeout(() => toast.classList.remove('visible'), 3200);
    };

    const updateCounter = () => { counter.textContent = grid.querySelectorAll('.post-it[data-note-id]').length; };

    const send = async (url, fields) => {
        const body = new URLSearchParams({ _csrf: section.dataset.csrf, ...fields });
        const response = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8', 'X-Requested-With': 'XMLHttpRequest' },
            body: body.toString(),
            credentials: 'same-origin'
        });
        const result = await response.json().catch(() => ({}));
        if (!response.ok || !result.ok) {
            throw new Error(result.message || (response.status === 419 ? 'La sesión expiró. Recarga la página.' : 'No se pudo guardar la nota.'));
        }
        return result;
    };

    const htmlToNode = html => {
        const tpl = document.createElement('template');
        tpl.innerHTML = html.trim();
        return tpl.content.firstElementChild;
    };

    // ---------- crear ----------
    composer.addEventListener('submit', async event => {
        event.preventDefault();
        const textarea = composer.elements.content;
        const content = textarea.value.trim();
        if (!content) { textarea.focus(); return; }
        const submit = composer.querySelector('button[type="submit"]');
        submit.disabled = true;
        try {
            const result = await send(section.dataset.saveUrl, { content, color: composer.elements.color.value });
            composer.after(htmlToNode(result.html));
            textarea.value = '';
            updateCounter();
            showToast('Nota pegada en la pizarra.');
        } catch (error) {
            showToast(error.message, true);
        } finally {
            submit.disabled = false;
        }
    });
    composer.elements.content.addEventListener('keydown', event => {
        if ((event.ctrlKey || event.metaKey) && event.key === 'Enter') composer.requestSubmit();
    });

    // ---------- editar / eliminar ----------
    const startEdit = note => {
        if (note.classList.contains('is-editing')) return;
        note.classList.add('is-editing');
        const original = note.innerHTML;
        let color = note.dataset.color;

        const form = document.createElement('form');
        form.className = 'post-it-edit';
        const textarea = document.createElement('textarea');
        textarea.rows = 4; textarea.maxLength = maxLength; textarea.required = true;
        textarea.value = note.dataset.content;
        textarea.setAttribute('aria-label', 'Editar nota');

        const bar = document.createElement('div');
        bar.className = 'composer-bar';
        const picker = document.createElement('div');
        picker.className = 'color-picker';
        COLORS.forEach(c => {
            const label = document.createElement('label');
            label.className = `swatch swatch-${c}`;
            label.title = COLOR_NAMES[c];
            const radio = document.createElement('input');
            radio.type = 'radio'; radio.name = 'edit-color-' + note.dataset.noteId; radio.value = c; radio.checked = c === color;
            radio.addEventListener('change', () => { color = c; });
            label.append(radio, document.createElement('span'));
            picker.appendChild(label);
        });
        const buttons = document.createElement('div');
        buttons.className = 'edit-buttons';
        const cancel = document.createElement('button');
        cancel.type = 'button'; cancel.className = 'button ghost small'; cancel.textContent = 'Cancelar';
        const save = document.createElement('button');
        save.type = 'submit'; save.className = 'button primary small'; save.textContent = 'Guardar';
        buttons.append(cancel, save);
        bar.append(picker, buttons);
        form.append(textarea, bar);

        note.textContent = '';
        note.appendChild(form);
        textarea.focus();
        textarea.setSelectionRange(textarea.value.length, textarea.value.length);

        const restore = () => { note.classList.remove('is-editing'); note.innerHTML = original; };
        cancel.addEventListener('click', restore);
        textarea.addEventListener('keydown', e => { if (e.key === 'Escape') restore(); });
        form.addEventListener('submit', async e => {
            e.preventDefault();
            const content = textarea.value.trim();
            if (!content) { textarea.focus(); return; }
            save.disabled = true;
            try {
                const result = await send(section.dataset.updateUrl, { note_id: note.dataset.noteId, content, color });
                note.replaceWith(htmlToNode(result.html));
                showToast('Nota actualizada.');
            } catch (error) {
                save.disabled = false;
                showToast(error.message, true);
            }
        });
    };

    const removeNote = async note => {
        if (!window.confirm('¿Eliminar esta nota de la pizarra?')) return;
        note.classList.add('is-removing');
        try {
            await send(section.dataset.deleteUrl, { note_id: note.dataset.noteId });
            note.remove();
            updateCounter();
            showToast('Nota eliminada.');
        } catch (error) {
            note.classList.remove('is-removing');
            showToast(error.message, true);
        }
    };

    grid.addEventListener('click', event => {
        const btn = event.target.closest('.post-it-btn');
        if (!btn) return;
        const note = btn.closest('.post-it[data-note-id]');
        if (!note) return;
        btn.dataset.action === 'edit' ? startEdit(note) : removeNote(note);
    });
})();
