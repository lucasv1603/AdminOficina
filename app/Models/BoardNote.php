<?php
declare(strict_types=1);

/** Notas tipo post-it de la pizarra ubicada sobre el tablero Kanban. */
class BoardNote
{
    public const COLORS = ['yellow', 'pink', 'blue', 'green', 'orange'];
    public const MAX_LENGTH = 600;

    public function __construct(private PDO $db) {}

    public function all(): array
    {
        $sql = 'SELECT n.id, n.user_id, n.content, n.color, n.created_at, n.updated_at, u.name AS author_name
                FROM board_notes n JOIN users u ON u.id = n.user_id
                ORDER BY n.created_at DESC, n.id DESC';
        return $this->db->query($sql)->fetchAll();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT n.id, n.user_id, n.content, n.color, n.created_at, n.updated_at, u.name AS author_name
                FROM board_notes n JOIN users u ON u.id = n.user_id WHERE n.id = ? LIMIT 1');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function create(int $userId, string $content, string $color): int
    {
        $s = $this->db->prepare('INSERT INTO board_notes (user_id, content, color) VALUES (?, ?, ?)');
        $s->execute([$userId, $content, $color]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, string $content, string $color): void
    {
        $s = $this->db->prepare('UPDATE board_notes SET content = ?, color = ? WHERE id = ?');
        $s->execute([$content, $color, $id]);
    }

    public function delete(int $id): void
    {
        $s = $this->db->prepare('DELETE FROM board_notes WHERE id = ?');
        $s->execute([$id]);
    }
}
