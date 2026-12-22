<?php
$statusLabels = ['pending'=>'Pendiente','in_progress'=>'En progreso','completed'=>'Completada'];
$priorityLabels = ['low'=>'Baja','medium'=>'Media','high'=>'Alta','urgent'=>'Urgente'];
$hLabels = ['created'=>'creó la tarea','status_changed'=>'cambió el estado','field_changed'=>'modificó un dato','assignees_changed'=>'actualizó los responsables','comment_added'=>'agregó un comentario','attachment_added'=>'adjuntó un archivo','attachment_removed'=>'eliminó un archivo adjunto'];
$esc = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$me = $_SESSION['user'];
?>
<div class="task-detail-heading">
    <div><a href="<?= BASE_URL ?>/tareas" class="text-link">← Volver al tablero</a><div class="eyebrow">TAREA #<?= (int)$task['id'] ?></div><h1><?= htmlspecialchars($task['title'], ENT_QUOTES, 'UTF-8') ?></h1><p class="muted">Creada por <?= htmlspecialchars($task['creator_name'], ENT_QUOTES, 'UTF-8') ?> · <?= date('d/m/Y H:i', strtotime($task['created_at'])) ?></p></div>
</div>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/adjuntos.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/adjuntos.css') ?: 1 ?>">
<?php if ($success): ?><div class="alert success">Los cambios se guardaron correctamente.</div><?php endif; ?>
<?php if (!empty($flash)): ?><div class="alert <?= $flash['ok'] ? 'success' : 'error' ?>"><?= $esc($flash['message']) ?></div><?php endif; ?>
<div class="task-detail-grid">
<section class="create-panel">
    <h2>Editar tarea</h2>
    <form method="post" action="<?= BASE_URL ?>/tareas/actualizar" class="task-form">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="task_id" value="<?= (int)$task['id'] ?>">
        <label class="field-wide">Título<input name="title" maxlength="180" required value="<?= htmlspecialchars($task['title'], ENT_QUOTES, 'UTF-8') ?>"></label>
        <label class="field-wide">Descripción<textarea name="description" rows="4" maxlength="10000"><?= htmlspecialchars((string)$task['description'], ENT_QUOTES, 'UTF-8') ?></textarea></label>
        <label>Prioridad<select name="priority"><?php foreach ($priorityLabels as $key=>$label): ?><option value="<?= $key ?>" <?= $task['priority']===$key?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select></label>
        <label>Vencimiento<input type="date" name="due_date" value="<?= htmlspecialchars((string)$task['due_date'], ENT_QUOTES, 'UTF-8') ?>"></label>
        <label class="field-wide">Responsables <span class="muted">(opcional, puedes elegir varios)</span><select name="assignees[]" multiple size="<?= max(2,min(5,count($users))) ?>" class="assignee-select"><?php $selected=array_map('intval',array_column($assignees,'id')); foreach($users as $u): ?><option value="<?= (int)$u['id'] ?>" <?= in_array((int)$u['id'],$selected,true)?'selected':'' ?>><?= htmlspecialchars($u['name'],ENT_QUOTES,'UTF-8') ?></option><?php endforeach; ?></select></label>
        <div class="form-actions field-wide"><button class="button primary" type="submit">Guardar cambios</button></div>
    </form>
    <div class="task-meta"><p><strong>Estado:</strong> <?= $statusLabels[$task['status']] ?? $task['status'] ?></p><p><strong>Prioridad:</strong> <?= $priorityLabels[$task['priority']] ?? $task['priority'] ?></p><p><strong>Responsables:</strong> <?= $assignees ? htmlspecialchars(implode(', ',array_column($assignees,'name')),ENT_QUOTES,'UTF-8') : 'Sin responsables' ?></p></div>
</section>
<section class="create-panel" id="comentarios">
    <h2>Comentarios (<?= count($comments) ?>)</h2>
    <form method="post" action="<?= BASE_URL ?>/tareas/comentar" class="comment-form"><input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf,ENT_QUOTES,'UTF-8') ?>"><input type="hidden" name="task_id" value="<?= (int)$task['id'] ?>"><label>Escribe un comentario<textarea name="comment" rows="3" maxlength="5000" required placeholder="Comparte una actualización..."></textarea></label><button class="button primary" type="submit">Publicar comentario</button></form>
    <div class="comment-list"><?php if (!$comments): ?><p class="muted">Todavía no hay comentarios.</p><?php endif; ?><?php foreach($comments as $c): ?><article class="comment-item"><div><strong><?= htmlspecialchars($c['user_name'],ENT_QUOTES,'UTF-8') ?></strong><small><?= date('d/m/Y H:i',strtotime($c['created_at'])) ?></small></div><p><?= nl2br(htmlspecialchars($c['comment'],ENT_QUOTES,'UTF-8')) ?></p></article><?php endforeach; ?></div>
</section>
</div>
<section class="create-panel attachments-panel" id="adjuntos">
    <h2>Archivos adjuntos<?= $attachments !== null ? ' (' . count($attachments) . ')' : '' ?></h2>
    <?php if ($attachments === null): ?>
        <div class="alert error">Falta crear la tabla de adjuntos. Ejecuta <strong>database/phase7_adjuntos_y_eliminacion.sql</strong> en phpMyAdmin.</div>
    <?php else: ?>
        <form method="post" action="<?= BASE_URL ?>/adjuntos/subir" enctype="multipart/form-data" class="attach-form">
            <input type="hidden" name="_csrf" value="<?= $esc($csrf) ?>"><input type="hidden" name="task_id" value="<?= (int)$task['id'] ?>">
            <input type="file" name="files[]" multiple required aria-label="Elegir archivos" accept=".<?= implode(',.', array_keys(TaskAttachment::TYPES)) ?>">
            <button class="button primary small" type="submit">Subir archivos</button>
        </form>
        <p class="muted attach-note">Hasta <?= TaskAttachment::MAX_PER_UPLOAD ?> archivos a la vez, máx. <?= TaskAttachment::formatSize(TaskAttachment::maxBytes()) ?> cada uno. Permitidos: <?= implode(', ', array_keys(TaskAttachment::TYPES)) ?>.</p>
        <?php if (!$attachments): ?><p class="muted">Todavía no hay archivos adjuntos.</p><?php endif; ?>
        <ul class="attach-list">
            <?php foreach ($attachments as $a): $ext = TaskAttachment::extension($a['original_name']); $canOpen = in_array($ext, TaskAttachment::INLINE, true); ?>
                <li>
                    <span class="attach-ext"><?= $esc(strtoupper($ext)) ?></span>
                    <div class="attach-info">
                        <strong title="<?= $esc($a['original_name']) ?>"><?= $esc($a['original_name']) ?></strong>
                        <small><?= $esc(TaskAttachment::formatSize((int)$a['size_bytes'])) ?> · <?= $esc($a['uploader_name']) ?> · <?= date('d/m/Y H:i', strtotime($a['created_at'])) ?></small>
                    </div>
                    <div class="attach-actions">
                        <?php if ($canOpen): ?><a class="button ghost small" href="<?= BASE_URL ?>/adjuntos/descargar?id=<?= (int)$a['id'] ?>&ver=1" target="_blank" rel="noopener">Ver</a><?php endif; ?>
                        <a class="button ghost small" href="<?= BASE_URL ?>/adjuntos/descargar?id=<?= (int)$a['id'] ?>">Descargar</a>
                        <?php if ($me['role'] === 'admin' || (int)$me['id'] === (int)$a['user_id']): ?>
                            <form method="post" action="<?= BASE_URL ?>/adjuntos/eliminar" onsubmit="return confirm('¿Eliminar el archivo «<?= $esc(addslashes($a['original_name'])) ?>»?')">
                                <input type="hidden" name="_csrf" value="<?= $esc($csrf) ?>"><input type="hidden" name="attachment_id" value="<?= (int)$a['id'] ?>">
                                <button class="button danger-ghost small" type="submit">Eliminar</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
<section class="create-panel history-panel"><h2>Historial de actividad</h2><?php if (!$history): ?><p class="muted">No hay movimientos registrados.</p><?php endif; ?><ol class="history-list"><?php foreach($history as $h): ?><li><strong><?= htmlspecialchars($h['user_name'],ENT_QUOTES,'UTF-8') ?></strong> <?= $hLabels[$h['action']] ?? htmlspecialchars($h['action'],ENT_QUOTES,'UTF-8') ?> <small><?= date('d/m/Y H:i',strtotime($h['created_at'])) ?></small><?php if ($h['old_value'] || $h['new_value']): ?><div class="history-values"><?php if ($h['old_value']): ?><span><?= htmlspecialchars($h['old_value'],ENT_QUOTES,'UTF-8') ?></span><?php endif; ?><?php if ($h['new_value']): ?><span>→ <?= htmlspecialchars($h['new_value'],ENT_QUOTES,'UTF-8') ?></span><?php endif; ?></div><?php endif; ?></li><?php endforeach; ?></ol></section>

<?php if (!empty($canDelete)): ?>
<section class="create-panel danger-zone" id="eliminar">
    <div><h2>Eliminar tarea</h2><p class="muted">Se borrarán la tarea, sus comentarios, su historial y sus archivos adjuntos. Esta acción no se puede deshacer.</p></div>
    <form method="post" action="<?= BASE_URL ?>/tareas/eliminar" onsubmit="return confirm('¿Eliminar definitivamente la tarea #<?= (int)$task['id'] ?>? Se perderán sus comentarios, historial y archivos adjuntos.')">
        <input type="hidden" name="_csrf" value="<?= $esc($csrf) ?>"><input type="hidden" name="task_id" value="<?= (int)$task['id'] ?>">
        <button class="button danger" type="submit">Eliminar tarea</button>
    </form>
</section>
<?php endif; ?>
