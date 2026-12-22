<?php
declare(strict_types=1);

class TaskHistory
{
    public function __construct(private PDO $db) {}

    public function forTask(int $id): array
    {
        $s = $this->db->prepare('SELECT h.*, u.name AS user_name FROM task_history h JOIN users u ON u.id = h.user_id WHERE h.task_id = ? ORDER BY h.created_at DESC, h.id DESC');
        $s->execute([$id]);
        return $s->fetchAll();
    }

    public function add(int $taskId, int $userId, string $action, ?string $oldValue, ?string $newValue): void
    {
        $s = $this->db->prepare('INSERT INTO task_history (task_id, user_id, action, old_value, new_value) VALUES (?, ?, ?, ?, ?)');
        $s->execute([$taskId, $userId, $action, $oldValue, $newValue]);
    }
}
