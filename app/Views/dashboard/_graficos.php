<?php
/** Gráficos del panel: SVG y CSS generados en el servidor, sin librerías externas. Variables: $counts, $totalTasks, $stats. */
$e = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$pct = fn(int $n, int $total) => $total > 0 ? round($n * 100 / $total, 1) : 0;

$statusInfo = ['pending' => ['Pendiente', '#7b8497'], 'in_progress' => ['En progreso', '#2f80c8'], 'completed' => ['Completada', '#25a06e']];
$priorityInfo = ['low' => ['Baja', '#8d96a8'], 'medium' => ['Media', '#4f7fd1'], 'high' => ['Alta', '#e8892b'], 'urgent' => ['Urgente', '#db1c36']];
$priorityMax = max(1, ...array_values($stats['priority']));
$dl = $stats['deadlines'];
$openTotal = $dl['overdue'] + $dl['today'] + $dl['soon'] + $dl['later'] + $dl['no_date'];
$deadlineRows = [
    ['Vencidas', $dl['overdue'], '#db1c36'], ['Vencen hoy', $dl['today'], '#e8892b'], ['Próximos 7 días', $dl['soon'], '#e0b100'],
    ['Más adelante', $dl['later'], '#4f7fd1'], ['Sin fecha', $dl['no_date'], '#8d96a8'],
];
$userMax = 1;
foreach ($stats['byUser'] as $u) $userMax = max($userMax, $u['pending'] + $u['in_progress'] + $u['completed']);
$monthMax = 1;
foreach ($stats['monthly'] as $m) $monthMax = max($monthMax, $m['created'], $m['completed']);
$completionRate = $totalTasks > 0 ? (int)round($counts['completed'] * 100 / $totalTasks) : 0;
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/graficos.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/graficos.css') ?: 1 ?>">
<div class="charts-grid">
    <section class="panel chart-panel" aria-labelledby="chStatus">
        <div class="panel-heading"><div><h2 id="chStatus">Tareas por estado</h2><p class="muted">Avance general del equipo.</p></div></div>
        <?php if ($totalTasks === 0): ?><p class="chart-empty">Aún no hay tareas para graficar.</p><?php else: ?>
        <div class="donut-wrap">
            <svg class="donut" width="170" height="170" style="max-width:100%" viewBox="0 0 100 100" role="img" aria-label="Gráfico de estados: <?php foreach ($statusInfo as $k => $i) echo $e($i[0] . ' ' . $counts[$k] . '. '); ?>">
                <circle cx="50" cy="50" r="38" fill="none" stroke="#edf0f5" stroke-width="14"/>
                <?php $offset = 0; foreach ($statusInfo as $key => [$label, $color]): $share = $pct($counts[$key], $totalTasks); if ($share <= 0) continue; ?>
                    <circle cx="50" cy="50" r="38" fill="none" stroke="<?= $color ?>" stroke-width="14" pathLength="100" stroke-dasharray="<?= $share ?> <?= 100 - $share ?>" stroke-dashoffset="<?= -$offset ?>" transform="rotate(-90 50 50)"><title><?= $e($label . ': ' . $counts[$key]) ?></title></circle>
                <?php $offset += $share; endforeach; ?>
                <text x="50" y="48" text-anchor="middle" class="donut-number"><?= $completionRate ?>%</text>
                <text x="50" y="60" text-anchor="middle" class="donut-caption">completado</text>
            </svg>
            <ul class="chart-legend">
                <?php foreach ($statusInfo as $key => [$label, $color]): ?>
                    <li><i style="background:<?= $color ?>"></i><span><?= $e($label) ?></span><strong><?= $counts[$key] ?></strong><small><?= $pct($counts[$key], $totalTasks) ?>%</small></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
    </section>

    <section class="panel chart-panel" aria-labelledby="chPriority">
        <div class="panel-heading"><div><h2 id="chPriority">Tareas por prioridad</h2><p class="muted">Incluye todas las tareas.</p></div></div>
        <?php if ($totalTasks === 0): ?><p class="chart-empty">Aún no hay tareas para graficar.</p><?php else: ?>
        <ul class="hbars">
            <?php foreach (array_reverse($priorityInfo, true) as $key => [$label, $color]): $n = $stats['priority'][$key]; ?>
                <li><span class="hbar-label"><?= $e($label) ?></span><span class="hbar-track"><span class="hbar-fill" style="display:block;height:100%;width:<?= $pct($n, $priorityMax) ?>%;background:<?= $color ?>"></span></span><strong><?= $n ?></strong></li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </section>

    <section class="panel chart-panel" aria-labelledby="chUsers">
        <div class="panel-heading"><div><h2 id="chUsers">Carga por responsable</h2><p class="muted">Tareas asignadas, según su estado.</p></div></div>
        <?php if (!$stats['byUser']): ?><p class="chart-empty">Aún no hay tareas asignadas.</p><?php else: ?>
        <ul class="hbars">
            <?php foreach ($stats['byUser'] as $u): $sum = $u['pending'] + $u['in_progress'] + $u['completed']; ?>
                <li><span class="hbar-label" title="<?= $e($u['name']) ?>"><?= $e($u['name']) ?></span>
                    <span class="hbar-track" style="--scale:<?= $pct($sum, $userMax) ?>%">
                        <span class="hbar-stack" style="display:flex;height:100%;width:<?= $pct($sum, $userMax) ?>%">
                            <?php foreach ($statusInfo as $key => [$label, $color]): if ($u[$key] <= 0) continue; ?><span style="flex:<?= $u[$key] ?>;background:<?= $color ?>" title="<?= $e($label . ': ' . $u[$key]) ?>"></span><?php endforeach; ?>
                        </span>
                    </span><strong><?= $sum ?></strong></li>
            <?php endforeach; ?>
        </ul>
        <ul class="chart-legend inline"><?php foreach ($statusInfo as [$label, $color]): ?><li><i style="background:<?= $color ?>"></i><span><?= $e($label) ?></span></li><?php endforeach; ?></ul>
        <?php endif; ?>
    </section>

    <section class="panel chart-panel" aria-labelledby="chDeadlines">
        <div class="panel-heading"><div><h2 id="chDeadlines">Plazos de tareas abiertas</h2><p class="muted">Pendientes y en progreso.</p></div></div>
        <?php if ($openTotal === 0): ?><p class="chart-empty">No hay tareas abiertas.</p><?php else: ?>
        <ul class="hbars">
            <?php foreach ($deadlineRows as [$label, $n, $color]): ?>
                <li><span class="hbar-label"><?= $e($label) ?></span><span class="hbar-track"><span class="hbar-fill" style="display:block;height:100%;width:<?= $pct($n, $openTotal) ?>%;background:<?= $color ?>"></span></span><strong><?= $n ?></strong></li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </section>

    <section class="panel chart-panel chart-wide" aria-labelledby="chMonthly">
        <div class="panel-heading"><div><h2 id="chMonthly">Creadas y completadas por mes</h2><p class="muted">Últimos <?= count($stats['monthly']) ?> meses. Una tarea cuenta como completada en el mes en que se movió a "Completada".</p></div>
            <ul class="chart-legend inline"><li><i style="background:#db1c36"></i><span>Creadas</span></li><li><i style="background:#25a06e"></i><span>Completadas</span></li></ul></div>
        <div class="vbars" role="img" aria-label="Tareas creadas y completadas por mes">
            <?php foreach ($stats['monthly'] as $m): ?>
                <div class="vbar-group">
                    <div class="vbar-pair">
                        <span class="vbar" style="height:<?= $pct($m['created'], $monthMax) ?>%;background:#db1c36" title="<?= $e($m['label'] . ' · creadas: ' . $m['created']) ?>"><b><?= $m['created'] ?></b></span>
                        <span class="vbar" style="height:<?= $pct($m['completed'], $monthMax) ?>%;background:#25a06e" title="<?= $e($m['label'] . ' · completadas: ' . $m['completed']) ?>"><b><?= $m['completed'] ?></b></span>
                    </div>
                    <span class="vbar-label"><?= $e($m['label']) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</div>
