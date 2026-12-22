(() => {
    const board = document.getElementById('kanbanBoard');
    if (!board) return;

    const formPanel = document.getElementById('taskFormPanel');
    const openForm = document.getElementById('openTaskForm');
    const closeForm = document.getElementById('closeTaskForm');
    const cancelForm = document.getElementById('cancelTaskForm');
    const toast = document.getElementById('boardToast');
    let draggedCard = null;

    const showToast = (message, isError = false) => {
        toast.textContent = message;
        toast.classList.toggle('toast-error', isError);
        toast.classList.add('visible');
        window.clearTimeout(showToast.timer);
        showToast.timer = window.setTimeout(() => toast.classList.remove('visible'), 3200);
    };

    const toggleForm = (show) => {
        formPanel.hidden = !show;
        if (show) formPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
    };
    openForm?.addEventListener('click', () => toggleForm(true));
    closeForm?.addEventListener('click', () => toggleForm(false));
    cancelForm?.addEventListener('click', () => toggleForm(false));

    const updateCounts = () => {
        document.querySelectorAll('.kanban-column').forEach(column => {
            const count = column.querySelectorAll('.task-card:not(.is-filtered-out):not(.is-search-out)').length;
            column.querySelector('.column-count').textContent = count;
        });
    };

    document.querySelectorAll('.task-card').forEach(card => {
        card.addEventListener('dragstart', event => {
            draggedCard = card;
            card.classList.add('dragging');
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', card.dataset.taskId);
        });
        card.addEventListener('dragend', () => {
            card.classList.remove('dragging');
            draggedCard = null;
            document.querySelectorAll('.task-list').forEach(zone => zone.classList.remove('drag-over'));
        });
    });

    document.querySelectorAll('.task-list').forEach(zone => {
        zone.addEventListener('dragover', event => {
            event.preventDefault();
            event.dataTransfer.dropEffect = 'move';
            zone.classList.add('drag-over');
        });
        zone.addEventListener('dragleave', event => {
            if (!zone.contains(event.relatedTarget)) zone.classList.remove('drag-over');
        });
        zone.addEventListener('drop', async event => {
            event.preventDefault();
            zone.classList.remove('drag-over');
            if (!draggedCard) return;

            const card = draggedCard;
            const newStatus = zone.dataset.dropzone;
            const oldZone = card.closest('.task-list');
            const oldStatus = oldZone.dataset.dropzone;
            if (newStatus === oldStatus) return;

            const originalNext = card.nextElementSibling;
            zone.prepend(card);
            card.classList.toggle('is-done', newStatus === 'completed');
            card.classList.add('saving');
            updateCounts();

            const body = new URLSearchParams({
                _csrf: board.dataset.csrf,
                task_id: card.dataset.taskId,
                status: newStatus
            });

            try {
                const response = await fetch(board.dataset.statusUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8', 'X-Requested-With': 'XMLHttpRequest' },
                    body: body.toString(),
                    credentials: 'same-origin'
                });
                const result = await response.json();
                if (!response.ok || !result.ok) throw new Error(result.message || 'No se pudo guardar el cambio.');
                showToast(newStatus === 'completed' ? 'Tarea completada y archivada. Búscala o ábrela desde «Ver todas las completadas».' : 'Tarea movida correctamente.');
            } catch (error) {
                card.classList.toggle('is-done', oldStatus === 'completed');
                if (originalNext && originalNext.parentElement === oldZone) oldZone.insertBefore(card, originalNext);
                else oldZone.appendChild(card);
                updateCounts();
                showToast(error.message || 'Error al actualizar la tarea.', true);
            } finally {
                card.classList.remove('saving');
            }
        });
    });
})();
