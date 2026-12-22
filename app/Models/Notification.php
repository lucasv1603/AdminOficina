<?php
declare(strict_types=1);

class Notification
{
    public function __construct(private PDO $db) {}

    public function createForUsers(array $userIds, int $actorId, int $taskId, string $message, string $url): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $userIds), fn($id) => $id > 0 && $id !== $actorId)));
        if (!$ids) return;
        $stmt = $this->db->prepare('INSERT INTO notifications (user_id, actor_id, task_id, message, url) VALUES (?, ?, ?, ?, ?)');
        foreach ($ids as $id) $stmt->execute([$id, $actorId, $taskId, $message, $url]);
    }

    public function unreadCount(int $userId): int
    {
        $s = $this->db->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
        $s->execute([$userId]);
        return (int)$s->fetchColumn();
    }

    public function forUser(int $userId, int $limit = 100): array
    {
        $limit = max(1, min(200, $limit));
        $s = $this->db->prepare("SELECT n.*, u.name AS actor_name FROM notifications n LEFT JOIN users u ON u.id = n.actor_id WHERE n.user_id = ? ORDER BY n.created_at DESC LIMIT {$limit}");
        $s->execute([$userId]);
        return $s->fetchAll();
    }

    public function markRead(int $notificationId, int $userId): void
    {
        $s = $this->db->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?');
        $s->execute([$notificationId, $userId]);
    }

    public function markAllRead(int $userId): void
    {
        $s = $this->db->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0');
        $s->execute([$userId]);
    }
}
