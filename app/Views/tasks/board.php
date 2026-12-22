<?php
$columns = [
    'pending' => ['title' => 'Pendiente', 'hint' => 'Por comenzar', 'class' => 'pending'],
    'in_progress' => ['title' => 'En progreso', 'hint' => 'En ejecución', 'class' => 'progress'],
    'completed' => ['title' => 'Completada', 'hint' => 'Finalizadas', 'class' => 'completed'],
];
$grouped = ['pending' => [], 'in_progress' => [], 'completed' => []];
foreach ($tasks as $task) $grouped[$task['status']][] = $task;
$priorityLabels = ['low' => 'Baja', 'medium' => 'Media', 'high' => 'Alta', 'urgent' => 'Urgente'];
?>
<div class="board-heading">
    <div><div class="eyebrow">TRABAJO COLABORATIVO</div><h1>Tablero de tareas</h1><p class="muted">Todas las tareas de la oficina</p></div>
    <button class="button primary" type="button" id="openTaskForm">＋ Nueva tarea</button>
</div>
<?php if ($success): ?><div class="alert success">La tarea se creó correctamente.</div><?php endif; ?>
<?php if (!empty($taskFlash)): ?><div class="alert <?= $taskFlash['ok'] ? 'success' : 'error' ?>"><?= htmlspecialchars($taskFlash['message'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/completadas.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/completadas.css') ?: 1 ?>">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/adjuntos.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/adjuntos.css') ?: 1 ?>">
<?php if (!empty($digest)): /* ====== CORREOS DE APERTURA Y CIERRE (solo administradores) ====== */
    $dgFlash = $digest['flash'] ?? null;
    $dgSet = $digest['settings'] ?? null;
    $dgSched = $digest['schedules'] ?? [];
    $dgCards = ['opening' => ['open', 'Correo de apertura', 'Cambios ocurridos antes de empezar la jornada.'], 'closing' => ['close', 'Correo de cierre', 'Cambios ocurridos durante la jornada.']];
    $esc = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/resumen.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/resumen.css') ?: 1 ?>">
<section class="digest-panel" id="resumen">
    <details <?= $dgFlash ? 'open' : '' ?>>
        <summary>
            <span class="digest-title">✉ Correos de apertura y cierre</span>
            <?php foreach ($dgSched as $kind => $sc): ?>
                <span class="digest-badge <?= (int)$sc['enabled'] ? 'on' : 'off' ?>"><?= $kind === 'opening' ? 'Apertura' : 'Cierre' ?> · <?= (int)$sc['enabled'] ? sprintf('%02d:00', (int)$sc['send_hour']) : 'desactivado' ?></span>
            <?php endforeach; ?>
        </summary>
        <div class="digest-body">
            <?php if ($dgFlash): ?><div class="alert <?= $dgFlash['ok'] ? 'success' : 'error' ?>"><?= $esc($dgFlash['message']) ?></div><?php endif; ?>
            <?php if (!empty($digest['missingTable'])): ?>
                <div class="alert error">Faltan tablas de los correos. Ejecuta en phpMyAdmin <strong>database/phase5_resumen_diario.sql</strong> y luego <strong>database/phase6_correo_apertura_cierre.sql</strong>.</div>
            <?php else: ?>
                <p class="muted">Cada correo incluye solo las tareas con cambios (comentarios, cambios de estado, ediciones, responsables y tareas creadas) dentro de las últimas horas que indiques. Si no hubo cambios, no se envía.</p>
                <?php if (!$digest['configured']): ?><div class="alert error">El correo saliente no está configurado. Completa <strong>config/mail.php</strong> (servidor SMTP, usuario, contraseña y remitente).</div><?php endif; ?>
                <form method="post" action="<?= BASE_URL ?>/resumen/guardar" class="digest-form">
                    <input type="hidden" name="_csrf" value="<?= $esc($csrf) ?>">
                    <?php foreach ($dgCards as $kind => [$prefix, $title, $hint]): $sc = $dgSched[$kind]; ?>
                        <fieldset class="digest-card">
                            <legend><?= $title ?></legend>
                            <p class="digest-hint"><?= $hint ?></p>
                            <label class="digest-check"><input type="checkbox" name="<?= $prefix ?>_enabled" value="1" <?= (int)$sc['enabled'] ? 'checked' : '' ?>> Enviar todos los días</label>
                            <div class="digest-pair">
                                <label>Hora de envío
                                    <select name="<?= $prefix ?>_hour"><?php for ($h = 0; $h < 24; $h++): ?><option value="<?= $h ?>" <?= (int)$sc['send_hour'] === $h ? 'selected' : '' ?>><?= sprintf('%02d:00', $h) ?></option><?php endfor; ?></select>
                                </label>
                                <label>Horas a incluir
                                    <input type="number" name="<?= $prefix ?>_window" min="1" max="72" value="<?= (int)$sc['window_hours'] ?>" required>
                                </label>
                            </div>
                            <p class="digest-status">Último proceso: <?= $sc['last_status'] ? $esc($sc['last_status']) : 'aún no se ha procesado.' ?></p>
                        </fieldset>
                    <?php endforeach; ?>
                    <label class="digest-check field-wide"><input type="checkbox" name="include_all_users" value="1" <?= (int)$dgSet['include_all_users'] === 1 ? 'checked' : '' ?>> Enviar ambos correos a todos los usuarios activos</label>
                    <label class="field-wide">Correos adicionales <small>(uno por línea o separados por coma)</small>
                        <textarea name="extra_recipients" rows="2" placeholder="jefe@empresa.cl"><?= $esc($dgSet['extra_recipients']) ?></textarea>
                    </label>
                    <div class="digest-actions"><button type="submit" class="button primary small">Guardar configuración</button></div>
                </form>
                <div class="digest-secondary">
                    <?php foreach (MailSchedule::KINDS as $kind => $label): ?>
                        <div class="digest-test">
                            <strong>Probar correo de <?= $label ?> (últimas <?= (int)$dgSched[$kind]['window_hours'] ?> h)</strong>
                            <div class="digest-actions">
                                <a class="button ghost small" href="<?= BASE_URL ?>/resumen/vista-previa?tipo=<?= $label ?>" target="_blank" rel="noopener">Vista previa</a>
                                <form method="post" action="<?= BASE_URL ?>/resumen/enviar" onsubmit="return confirm('¿Enviar ahora el correo de <?= $label ?> a todos los destinatarios?')">
                                    <input type="hidden" name="_csrf" value="<?= $esc($csrf) ?>"><input type="hidden" name="tipo" value="<?= $label ?>">
                                    <button type="submit" class="button ghost small">Enviar ahora</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p class="digest-status">La vista previa y el envío manual usan la configuración guardada.</p>
            <?php endif; ?>
        </div>
    </details>
</section>
<?php endif; ?>

<section class="create-panel" id="taskFormPanel" hidden>
    <div class="panel-heading"><div><h2>Nueva tarea</h2><p class="muted">El creador quedará registrado automáticamente. Asignar responsables es opcional.</p></div><button type="button" class="close-button" id="closeTaskForm" aria-label="Cerrar">×</button></div>
    <form method="post" action="<?= BASE_URL ?>/tareas/guardar" class="task-form">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
        <label class="field-wide">Título de la tarea<input type="text" name="title" maxlength="180" placeholder="Ej. Revisar inventario de equipos" required></label>
        <label class="field-wide">Descripción<textarea name="description" rows="3" maxlength="10000" placeholder="Describe qué se necesita realizar..."></textarea></label>
        <label>Prioridad<select name="priority"><option value="low">Baja</option><option value="medium" selected>Media</option><option value="high">Alta</option><option value="urgent">Urgente</option></select></label>
        <label>Fecha de vencimiento<input type="date" name="due_date"></label>
        <label class="field-wide">Responsables <span class="muted inline-hint">Opcional · Puedes seleccionar varios integrantes.</span>
            <select name="assignees[]" multiple size="<?= max(2, min(5, count($users))) ?>" class="assignee-select">
                <?php foreach ($users as $user): ?><option value="<?= (int)$user['id'] ?>"><?= htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?>
            </select>
            <small>Mantén presionada la tecla Ctrl (Windows) para seleccionar más de una persona. Puedes dejarlo vacío.</small>
        </label>
        <div class="form-actions field-wide"><button type="button" class="button ghost" id="cancelTaskForm">Cancelar</button><button type="submit" class="button primary">Crear tarea</button></div>
    </form>
</section>

<?php /* ====== PIZARRA DE NOTAS (post-it), encima del tablero ====== */ ?>
<section class="notes-board" id="notesBoard" aria-labelledby="notesTitle"
    data-csrf="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>" data-max="<?= BoardNote::MAX_LENGTH ?>"
    data-save-url="<?= BASE_URL ?>/notas/guardar" data-update-url="<?= BASE_URL ?>/notas/actualizar" data-delete-url="<?= BASE_URL ?>/notas/eliminar">
    <div class="notes-heading">
        <div><h2 id="notesTitle">Pizarra de notas</h2><p class="muted">Anotaciones rápidas para todo el equipo. Solo el autor o un administrador puede editar o eliminar una nota.</p></div>
        <span class="notes-counter">Notas: <strong id="notesCount"><?= count($notes) ?></strong></span>
    </div>
    <div class="notes-grid" id="notesGrid">
        <form class="post-it-composer" id="noteComposer" autocomplete="off">
            <textarea name="content" rows="4" maxlength="<?= BoardNote::MAX_LENGTH ?>" placeholder="Escribe una nota y pégala en la pizarra… (Ctrl + Enter para pegar)" aria-label="Nueva nota" required></textarea>
            <div class="composer-bar">
                <div class="color-picker" role="radiogroup" aria-label="Color de la nota">
                    <?php $colorNames = ['yellow' => 'Amarillo', 'pink' => 'Rosado', 'blue' => 'Azul', 'green' => 'Verde', 'orange' => 'Naranjo'];
                    foreach (BoardNote::COLORS as $i => $color): ?>
                        <label class="swatch swatch-<?= $color ?>" title="<?= $colorNames[$color] ?>"><input type="radio" name="color" value="<?= $color ?>" <?= $i === 0 ? 'checked' : '' ?>><span></span></label>
                    <?php endforeach; ?>
                </div>
                <button type="submit" class="button primary small">Pegar nota</button>
            </div>
        </form>
        <?php foreach ($notes as $note) require __DIR__ . '/_note.php'; ?>
    </div>
</section>

<?php /* ====== FILTRO POR MES Y DÍA ====== */ ?>
<section class="date-filter" id="dateFilter" aria-label="Buscar y filtrar tareas">
    <div class="task-search">
        <input type="search" id="taskSearch" placeholder="Buscar tareas por palabra clave: título, descripción, responsable, creador o #número…" aria-label="Buscar tareas" autocomplete="off" maxlength="100">
        <button type="button" class="button ghost small" id="taskSearchClear" hidden>Borrar búsqueda</button>
    </div>
    <p class="filter-summary" id="searchSummary" role="status" aria-live="polite"></p>
    <div class="date-filter-row">
        <label>Filtrar por<select id="filterBasis"><option value="due">Fecha de vencimiento</option><option value="created">Fecha de creación</option></select></label>
        <label>Mes<select id="filterMonth"><option value="">Todos los meses</option></select></label>
        <div class="date-filter-quick">
            <button type="button" class="button ghost small" id="filterThisMonth">Este mes</button>
            <button type="button" class="button ghost small" id="filterToday">Hoy</button>
            <button type="button" class="button ghost small" id="filterClear" hidden>Quitar filtro</button>
        </div>
    </div>
    <div class="day-picker" id="dayPicker" hidden>
        <span class="day-picker-label">Días del mes <small>(puedes elegir varios; sin selección se muestra el mes completo)</small></span>
        <div class="day-chips" id="dayChips"></div>
    </div>
    <p class="filter-summary" id="filterSummary" role="status" aria-live="polite"></p>
</section>

<div class="kanban-board" id="kanbanBoard" data-csrf="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>" data-status-url="<?= BASE_URL ?>/tareas/estado">
<?php foreach ($columns as $status => $column): ?>
    <section class="kanban-column <?= $column['class'] ?>" data-status="<?= $status ?>">
        <div class="column-heading"><div><span class="column-dot"></span><strong><?= $column['title'] ?></strong><small><?= $column['hint'] ?></small></div><span class="column-count"><?= count($grouped[$status]) ?></span></div>
        <?php if ($status === 'completed'): ?><div class="done-note"><span>Las completadas se ocultan para no saturar el tablero. Arrastra una tarjeta aquí para completarla; la búsqueda sí las encuentra.</span><a class="button ghost small" href="<?= BASE_URL ?>/tareas/completadas">Ver todas las completadas →</a></div><?php endif; ?>
        <div class="task-list" data-dropzone="<?= $status ?>">
        <?php foreach ($grouped[$status] as $task): ?>
            <article class="task-card<?= $status === 'completed' ? ' is-done' : '' ?>" draggable="true" data-task-id="<?= (int)$task['id'] ?>" data-due="<?= htmlspecialchars((string)($task['due_date'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" data-search="<?= htmlspecialchars(implode(' ', array_filter(['#' . (int)$task['id'], $task['title'], (string)($task['description'] ?? ''), implode(' ', array_column($task['assignees'], 'name')), $task['creator_name']])), ENT_QUOTES, 'UTF-8') ?>" data-created="<?= htmlspecialchars(substr((string)$task['created_at'], 0, 10), ENT_QUOTES, 'UTF-8') ?>">
                <div class="task-card-top"><span class="priority priority-<?= htmlspecialchars($task['priority'], ENT_QUOTES, 'UTF-8') ?>"><?= $priorityLabels[$task['priority']] ?? 'Media' ?></span><span class="task-number"><?php if (!empty($task['attachment_count'])): ?><span class="task-attach" title="<?= (int)$task['attachment_count'] ?> archivo(s) adjunto(s)">📎 <?= (int)$task['attachment_count'] ?></span> <?php endif; ?>#<?= (int)$task['id'] ?></span></div>
                <h3><a class="task-title-link" href="<?= BASE_URL ?>/tareas/ver?id=<?= (int)$task['id'] ?>"><?= htmlspecialchars($task['title'], ENT_QUOTES, 'UTF-8') ?></a></h3>
                <?php if (!empty($task['description'])): ?><p class="task-description"><?= nl2br(htmlspecialchars($task['description'], ENT_QUOTES, 'UTF-8')) ?></p><?php endif; ?>
                <?php if (!empty($task['due_date'])): ?><div class="task-due">Vence: <?= htmlspecialchars(date('d/m/Y', strtotime($task['due_date'])), ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                <div class="task-card-footer"><div class="assignee-list">
                    <?php if ($task['assignees']): foreach ($task['assignees'] as $assignee): ?><span class="assignee-chip" title="<?= htmlspecialchars($assignee['name'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(mb_strtoupper(mb_substr($assignee['name'], 0, 1)), ENT_QUOTES, 'UTF-8') ?> <?= htmlspecialchars($assignee['name'], ENT_QUOTES, 'UTF-8') ?></span><?php endforeach; else: ?><span class="unassigned">Sin responsables</span><?php endif; ?>
                </div><a class="text-link" href="<?= BASE_URL ?>/tareas/ver?id=<?= (int)$task['id'] ?>">Ver detalle · comentarios</a><span class="creator-label">Creada por <?= htmlspecialchars($task['creator_name'], ENT_QUOTES, 'UTF-8') ?></span></div>
            </article>
        <?php endforeach; ?>
        </div>
    </section>
<?php endforeach; ?>
</div>
<div class="toast" id="boardToast" role="status" aria-live="polite"></div>
<script src="<?= BASE_URL ?>/assets/js/kanban.js" defer></script>
<script src="<?= BASE_URL ?>/assets/js/notas.js" defer></script>
<script src="<?= BASE_URL ?>/assets/js/filtro-fechas.js" defer></script>
<script src="<?= BASE_URL ?>/assets/js/buscador-tareas.js" defer></script>
