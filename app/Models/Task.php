<?php
declare(strict_types=1);

class Task
{
    public function __construct(private PDO $db) {}

    public function dashboardCounts(): array
    {
        $counts = ['pending' => 0, 'in_progress' => 0, 'completed' => 0];
        foreach ($this->db->query('SELECT status, COUNT(*) AS total FROM tasks GROUP BY status')->fetchAll() as $row) {
            $counts[$row['status']] = (int)$row['total'];
        }
        return $counts;
    }

    /** Datos agregados para los gráficos del panel. */
    public function dashboardStats(int $months = 6): array
    {
        $months = max(2, min(12, $months));
        $priority = ['low' => 0, 'medium' => 0, 'high' => 0, 'urgent' => 0];
        foreach ($this->db->query('SELECT priority, COUNT(*) AS total FROM tasks GROUP BY priority')->fetchAll() as $row) {
            $priority[$row['priority']] = (int)$row['total'];
        }

        // Plazos: solo tareas que no están completadas.
        $deadlines = $this->db->query(
            "SELECT
                SUM(due_date IS NOT NULL AND due_date < CURDATE()) AS overdue,
                SUM(due_date = CURDATE()) AS today,
                SUM(due_date > CURDATE() AND due_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)) AS soon,
                SUM(due_date > DATE_ADD(CURDATE(), INTERVAL 7 DAY)) AS later,
                SUM(due_date IS NULL) AS no_date
             FROM tasks WHERE status <> 'completed'"
        )->fetch() ?: [];
        $deadlines = array_map('intval', array_merge(['overdue' => 0, 'today' => 0, 'soon' => 0, 'later' => 0, 'no_date' => 0], array_map(fn($v) => $v ?? 0, $deadlines)));

        // Carga por responsable (apilada por estado), más las tareas sin responsable.
        $byUser = [];
        $rows = $this->db->query(
            'SELECT u.name, t.status, COUNT(*) AS total
             FROM task_assignees ta INNER JOIN tasks t ON t.id = ta.task_id INNER JOIN users u ON u.id = ta.user_id
             GROUP BY u.id, u.name, t.status'
        )->fetchAll();
        foreach ($rows as $row) {
            $byUser[$row['name']] ??= ['name' => $row['name'], 'pending' => 0, 'in_progress' => 0, 'completed' => 0];
            $byUser[$row['name']][$row['status']] = (int)$row['total'];
        }
        $unassigned = $this->db->query(
            'SELECT t.status, COUNT(*) AS total FROM tasks t LEFT JOIN task_assignees ta ON ta.task_id = t.id WHERE ta.task_id IS NULL GROUP BY t.status'
        )->fetchAll();
        if ($unassigned) {
            $row = ['name' => 'Sin asignar', 'pending' => 0, 'in_progress' => 0, 'completed' => 0];
            foreach ($unassigned as $u) $row[$u['status']] = (int)$u['total'];
            $byUser['__none'] = $row;
        }
        $byUser = array_values($byUser);
        usort($byUser, fn($a, $b) => ($b['pending'] + $b['in_progress'] + $b['completed']) <=> ($a['pending'] + $a['in_progress'] + $a['completed']));
        $byUser = array_slice($byUser, 0, 8);

        // Tareas creadas y completadas por mes.
        $names = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
        $monthly = [];
        $first = new DateTimeImmutable('first day of this month');
        for ($i = $months - 1; $i >= 0; $i--) {
            $d = $first->modify("-{$i} months");
            $monthly[$d->format('Y-m')] = ['label' => $names[(int)$d->format('n') - 1] . ' ' . $d->format('y'), 'created' => 0, 'completed' => 0];
        }
        $from = $first->modify('-' . ($months - 1) . ' months')->format('Y-m-d');
        $stmt = $this->db->prepare("SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS total FROM tasks WHERE created_at >= ? GROUP BY ym");
        $stmt->execute([$from]);
        foreach ($stmt->fetchAll() as $row) if (isset($monthly[$row['ym']])) $monthly[$row['ym']]['created'] = (int)$row['total'];
        $stmt = $this->db->prepare("SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(DISTINCT task_id) AS total FROM task_history WHERE action = 'status_changed' AND new_value = 'completed' AND created_at >= ? GROUP BY ym");
        $stmt->execute([$from]);
        foreach ($stmt->fetchAll() as $row) if (isset($monthly[$row['ym']])) $monthly[$row['ym']]['completed'] = (int)$row['total'];

        return ['priority' => $priority, 'deadlines' => $deadlines, 'byUser' => $byUser, 'monthly' => array_values($monthly)];
    }

    public function count(): int
    {
        return (int)$this->db->query('SELECT COUNT(*) FROM tasks')->fetchColumn();
    }

    public function latest(int $limit = 8): array
    {
        $limit = max(1, min(50, $limit));
        $sql = "SELECT t.id, t.title, t.status, t.priority, t.due_date, creator.name AS creator_name,
                       GROUP_CONCAT(DISTINCT a.name ORDER BY a.name SEPARATOR ', ') AS assignees
                FROM tasks t
                INNER JOIN users creator ON creator.id = t.created_by
                LEFT JOIN task_assignees ta ON ta.task_id = t.id
                LEFT JOIN users a ON a.id = ta.user_id
                GROUP BY t.id ORDER BY t.created_at DESC LIMIT {$limit}";
        return $this->db->query($sql)->fetchAll();
    }

    public function allForBoard(): array
    {
        $sql = "SELECT t.id, t.title, t.description, t.status, t.priority, t.due_date,
                       t.created_at, t.updated_at, creator.name AS creator_name,
                       GROUP_CONCAT(DISTINCT CONCAT(a.id, ':', a.name) ORDER BY a.name SEPARATOR '|') AS assignee_data__ATTACH__
                FROM tasks t
                INNER JOIN users creator ON creator.id = t.created_by
                LEFT JOIN task_assignees ta ON ta.task_id = t.id
                LEFT JOIN users a ON a.id = ta.user_id AND a.is_active = 1
                GROUP BY t.id ORDER BY FIELD(t.priority, 'urgent','high','medium','low'),
                         (t.due_date IS NULL), t.due_date, t.created_at DESC";
        try {
            // Con el contador de adjuntos; si aún no se ejecutó phase7 (tabla inexistente), se carga el tablero sin él.
            $tasks = $this->db->query(str_replace('__ATTACH__', ", (SELECT COUNT(*) FROM task_attachments x WHERE x.task_id = t.id) AS attachment_count", $sql))->fetchAll();
        } catch (PDOException $e) {
            $tasks = $this->db->query(str_replace('__ATTACH__', '', $sql))->fetchAll();
        }
        foreach ($tasks as &$task) {
            $task['assignees'] = [];
            if (!empty($task['assignee_data'])) {
                foreach (explode('|', $task['assignee_data']) as $item) {
                    [$id, $name] = array_pad(explode(':', $item, 2), 2, '');
                    $task['assignees'][] = ['id' => (int)$id, 'name' => $name];
                }
            }
            unset($task['assignee_data']);
        }
        unset($task);
        return $tasks;
    }

    /** Crea la tarea y sus responsables en una única transacción. Cero responsables es válido. */
    /** Todas las tareas completadas, las más recientes primero (fecha de cierre = último paso a "completed"). */
    public function allCompleted(): array
    {
        $rows = $this->db->query("SELECT t.id, t.title, t.description, t.priority, t.due_date, t.created_at, creator.name AS creator_name,
                COALESCE((SELECT MAX(h.created_at) FROM task_history h WHERE h.task_id = t.id AND h.action = 'status_changed' AND h.new_value = 'completed'), t.updated_at) AS completed_at,
                GROUP_CONCAT(DISTINCT a.name ORDER BY a.name SEPARATOR ', ') AS assignee_names
            FROM tasks t
            INNER JOIN users creator ON creator.id = t.created_by
            LEFT JOIN task_assignees ta ON ta.task_id = t.id
            LEFT JOIN users a ON a.id = ta.user_id AND a.is_active = 1
            WHERE t.status = 'completed'
            GROUP BY t.id ORDER BY completed_at DESC, t.id DESC")->fetchAll();
        return $rows;
    }

    public function create(array $data, int $creatorId, array $assigneeIds): int
    {
        $assigneeIds = array_values(array_unique(array_filter(array_map('intval', $assigneeIds), fn($id) => $id > 0)));
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO tasks (title, description, status, priority, created_by, due_date)
                 VALUES (:title, :description, :status, :priority, :created_by, :due_date)'
            );
            $stmt->execute([
                'title' => $data['title'],
                'description' => $data['description'] !== '' ? $data['description'] : null,
                'status' => 'pending',
                'priority' => $data['priority'],
                'created_by' => $creatorId,
                'due_date' => $data['due_date'] !== '' ? $data['due_date'] : null,
            ]);
            $taskId = (int)$this->db->lastInsertId();

            if ($assigneeIds) {
                $check = $this->db->prepare('SELECT id FROM users WHERE id = ? AND is_active = 1');
                $insert = $this->db->prepare('INSERT INTO task_assignees (task_id, user_id, assigned_by) VALUES (?, ?, ?)');
                foreach ($assigneeIds as $userId) {
                    $check->execute([$userId]);
                    if (!$check->fetchColumn()) {
                        throw new InvalidArgumentException('Seleccionaste un usuario inexistente o inactivo.');
                    }
                    $insert->execute([$taskId, $userId, $creatorId]);
                }
            }

            $history = $this->db->prepare(
                "INSERT INTO task_history (task_id, user_id, action, old_value, new_value)
                 VALUES (?, ?, 'created', NULL, ?)"
            );
            $history->execute([$taskId, $creatorId, 'pending']);
            $this->db->commit();
            return $taskId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    /** Cambia estado y registra el movimiento de forma atómica. */
    public function changeStatus(int $taskId, string $newStatus, int $userId): string
    {
        $allowed = ['pending', 'in_progress', 'completed'];
        if (!in_array($newStatus, $allowed, true)) {
            throw new InvalidArgumentException('Estado no válido.');
        }
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT status FROM tasks WHERE id = ? FOR UPDATE');
            $stmt->execute([$taskId]);
            $oldStatus = $stmt->fetchColumn();
            if ($oldStatus === false) throw new RuntimeException('La tarea no existe.');
            if ($oldStatus === $newStatus) {
                $this->db->commit();
                return (string)$oldStatus;
            }
            $update = $this->db->prepare('UPDATE tasks SET status = ? WHERE id = ?');
            $update->execute([$newStatus, $taskId]);
            $history = $this->db->prepare(
                "INSERT INTO task_history (task_id, user_id, action, old_value, new_value)
                 VALUES (?, ?, 'status_changed', ?, ?)"
            );
            $history->execute([$taskId, $userId, $oldStatus, $newStatus]);
            $participants = $this->participantIds($taskId);
            (new Notification($this->db))->createForUsers($participants, $userId, $taskId, 'El estado de una tarea en la que participas cambió.', BASE_URL . '/tareas/ver?id=' . $taskId);
            $this->db->commit();
            return (string)$oldStatus;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    /** Elimina la tarea (con sus comentarios, historial y adjuntos en BD) y deja constancia. Devuelve los archivos físicos a borrar. */
    public function deleteTask(int $taskId, int $userId): array
    {
        $task = $this->find($taskId);
        if (!$task) throw new RuntimeException('La tarea no existe.');
        $stored = [];
        $this->db->beginTransaction();
        try {
            try { $stored = (new TaskAttachment($this->db))->storedNamesForTask($taskId); } catch (PDOException $e) { $stored = []; }
            $this->db->prepare('INSERT INTO task_deletions (task_id, title, deleted_by) VALUES (?, ?, ?)')->execute([$taskId, $task['title'], $userId]);
            $this->db->prepare('DELETE FROM tasks WHERE id = ?')->execute([$taskId]);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
        return $stored;
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare("SELECT t.*, creator.name AS creator_name FROM tasks t JOIN users creator ON creator.id = t.created_by WHERE t.id = ? LIMIT 1");
        $s->execute([$id]);
        $task = $s->fetch();
        return $task ?: null;
    }

    /** Actualiza datos y responsables; devuelve los responsables recién asignados. */
    public function updateDetails(int $taskId, array $data, array $assigneeIds, int $actorId): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $assigneeIds), fn($id) => $id > 0)));
        $this->db->beginTransaction();
        try {
            $lock = $this->db->prepare('SELECT title, description, priority, due_date FROM tasks WHERE id = ? FOR UPDATE');
            $lock->execute([$taskId]);
            $old = $lock->fetch();
            if (!$old) throw new RuntimeException('La tarea no existe.');

            if ($ids) {
                $check = $this->db->prepare('SELECT id FROM users WHERE id = ? AND is_active = 1');
                foreach ($ids as $id) {
                    $check->execute([$id]);
                    if (!$check->fetchColumn()) throw new InvalidArgumentException('Seleccionaste un usuario inexistente o inactivo.');
                }
            }

            $update = $this->db->prepare('UPDATE tasks SET title = ?, description = ?, priority = ?, due_date = ? WHERE id = ?');
            $update->execute([$data['title'], $data['description'] !== '' ? $data['description'] : null, $data['priority'], $data['due_date'] !== '' ? $data['due_date'] : null, $taskId]);

            $currentStmt = $this->db->prepare('SELECT user_id FROM task_assignees WHERE task_id = ?');
            $currentStmt->execute([$taskId]);
            $current = array_map('intval', array_column($currentStmt->fetchAll(), 'user_id'));
            $newlyAssigned = array_values(array_diff($ids, $current));

            $delete = $this->db->prepare('DELETE FROM task_assignees WHERE task_id = ?');
            $delete->execute([$taskId]);
            $insert = $this->db->prepare('INSERT INTO task_assignees (task_id, user_id, assigned_by) VALUES (?, ?, ?)');
            foreach ($ids as $id) $insert->execute([$taskId, $id, $actorId]);

            $history = $this->db->prepare('INSERT INTO task_history (task_id, user_id, action, old_value, new_value) VALUES (?, ?, ?, ?, ?)');
            foreach (['title' => 'Título', 'description' => 'Descripción', 'priority' => 'Prioridad', 'due_date' => 'Vencimiento'] as $field => $label) {
                $before = (string)($old[$field] ?? '');
                $after = (string)($data[$field] ?? '');
                if ($before !== $after) $history->execute([$taskId, $actorId, 'field_changed', $label . ': ' . ($before !== '' ? $before : '(vacío)'), $label . ': ' . ($after !== '' ? $after : '(vacío)')]);
            }
            if (array_diff($ids, $current) || array_diff($current, $ids)) {
                $history->execute([$taskId, $actorId, 'assignees_changed', implode(',', $current), implode(',', $ids)]);
            }
            $this->db->commit();
            return $newlyAssigned;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function participantIds(int $taskId): array
    {
        $s = $this->db->prepare('SELECT created_by AS user_id FROM tasks WHERE id = ? UNION SELECT user_id FROM task_assignees WHERE task_id = ?');
        $s->execute([$taskId, $taskId]);
        return array_map('intval', array_column($s->fetchAll(), 'user_id'));
    }

}
