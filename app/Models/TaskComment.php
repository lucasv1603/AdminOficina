<?php
declare(strict_types=1);

class TaskComment
{
    public function __construct(private PDO $db) {}

    public function forTask(int $id): array
    {
        $s = $this->db->prepare('SELECT c.*, u.name AS user_name FROM task_comments c JOIN users u ON u.id = c.user_id WHERE c.task_id = ? ORDER BY c.created_at ASC, c.id ASC');
        $s->execute([$id]);
        return $s->fetchAll();
    }

    public function create(int $taskId, int $userId, string $comment): int
    {
        $s = $this->db->prepare('INSERT INTO task_comments (task_id, user_id, comment) VALUES (?, ?, ?)');
        $s->execute([$taskId, $userId, $comment]);
        return (int)$this->db->lastInsertId();
    }
}
