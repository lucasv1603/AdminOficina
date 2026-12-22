<?php $e = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); $pl = ['low'=>'Baja','medium'=>'Media','high'=>'Alta','urgent'=>'Urgente']; ?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/completadas.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/completadas.css') ?: 1 ?>">
<div class="board-heading"><div><div class="eyebrow">ARCHIVO</div><h1>Tareas completadas</h1><p class="muted" id="doneSummary"><?= count($tasks) ?> tareas completadas</p></div><a class="button ghost" href="<?= BASE_URL ?>/tareas">← Volver al tablero</a></div>
<?php if (!$tasks): ?>
    <div class="done-empty">Aún no hay tareas completadas.</div>
<?php else: ?>
<div class="done-tools"><input type="search" id="doneSearch" placeholder="Buscar entre las completadas: título, descripción, responsable o #número…" aria-label="Buscar tareas completadas" autocomplete="off" maxlength="100"></div>
<table class="done-table" id="doneTable" data-csrf="<?= $e($csrf) ?>" data-status-url="<?= BASE_URL ?>/tareas/estado">
<thead><tr><th>#</th><th>Tarea</th><th class="col-hide">Responsables</th><th class="col-hide">Completada</th><th></th></tr></thead>
<tbody>
<?php foreach ($tasks as $t): ?>
<tr data-id="<?= (int)$t['id'] ?>" data-search="<?= $e('#' . $t['id'] . ' ' . $t['title'] . ' ' . ($t['description'] ?? '') . ' ' . ($t['assignee_names'] ?? '') . ' ' . $t['creator_name']) ?>">
    <td>#<?= (int)$t['id'] ?></td>
    <td><a href="<?= BASE_URL ?>/tareas/ver?id=<?= (int)$t['id'] ?>"><?= $e($t['title']) ?></a><br><small>Prioridad <?= $e($pl[$t['priority']] ?? 'Media') ?> · creada por <?= $e($t['creator_name']) ?></small></td>
    <td class="col-hide"><?= $t['assignee_names'] ? $e($t['assignee_names']) : '<small>Sin responsables</small>' ?></td>
    <td class="col-hide"><?= $e(date('d/m/Y H:i', strtotime($t['completed_at']))) ?></td>
    <td><button type="button" class="button ghost small reopen-btn">Reabrir</button></td>
</tr>
<?php endforeach; ?>
</tbody></table>
<script src="<?= BASE_URL ?>/assets/js/completadas.js?v=<?= @filemtime(__DIR__ . '/../../../public/assets/js/completadas.js') ?: 1 ?>" defer></script>
<?php endif; ?>
