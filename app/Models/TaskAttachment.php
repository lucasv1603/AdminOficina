<?php
declare(strict_types=1);

/** Archivos adjuntos de una tarea. Los archivos se guardan con un nombre aleatorio y sin extensión, fuera de public/. */
class TaskAttachment
{
    public const MAX_PER_TASK = 25;
    public const MAX_PER_UPLOAD = 5;
    /** Extensiones permitidas y su tipo de contenido. */
    public const TYPES = [
        'pdf' => 'application/pdf', 'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls' => 'application/vnd.ms-excel', 'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'ppt' => 'application/vnd.ms-powerpoint', 'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'txt' => 'text/plain; charset=utf-8', 'csv' => 'text/csv; charset=utf-8',
        'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif', 'webp' => 'image/webp',
        'zip' => 'application/zip', 'rar' => 'application/vnd.rar', '7z' => 'application/x-7z-compressed',
    ];
    /** Se pueden abrir en el navegador; el resto siempre se descarga. */
    public const INLINE = ['png', 'jpg', 'jpeg', 'gif', 'webp', 'pdf'];
    public const IMAGES = ['png', 'jpg', 'jpeg', 'gif', 'webp'];

    public function __construct(private PDO $db) {}

    public static function directory(): string { return defined('UPLOAD_DIR') ? UPLOAD_DIR : dirname(__DIR__, 2) . '/storage/adjuntos'; }
    public static function maxBytes(): int { return defined('UPLOAD_MAX_BYTES') ? (int)UPLOAD_MAX_BYTES : 10 * 1024 * 1024; }
    public static function extension(string $name): string { return strtolower(pathinfo($name, PATHINFO_EXTENSION)); }
    public static function path(string $storedName): string { return self::directory() . '/' . $storedName; }

    public static function formatSize(int $bytes): string
    {
        if ($bytes >= 1048576) return number_format($bytes / 1048576, 1, ',', '.') . ' MB';
        if ($bytes >= 1024) return number_format($bytes / 1024, 0, ',', '.') . ' KB';
        return $bytes . ' B';
    }

    public function forTask(int $taskId): array
    {
        $s = $this->db->prepare('SELECT a.*, u.name AS uploader_name FROM task_attachments a JOIN users u ON u.id = a.user_id WHERE a.task_id = ? ORDER BY a.created_at DESC, a.id DESC');
        $s->execute([$taskId]);
        return $s->fetchAll();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM task_attachments WHERE id = ?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function countForTask(int $taskId): int
    {
        $s = $this->db->prepare('SELECT COUNT(*) FROM task_attachments WHERE task_id = ?');
        $s->execute([$taskId]);
        return (int)$s->fetchColumn();
    }

    public function storedNamesForTask(int $taskId): array
    {
        $s = $this->db->prepare('SELECT stored_name FROM task_attachments WHERE task_id = ?');
        $s->execute([$taskId]);
        return array_column($s->fetchAll(), 'stored_name');
    }

    public function create(int $taskId, int $userId, string $originalName, string $storedName, int $size): int
    {
        $s = $this->db->prepare('INSERT INTO task_attachments (task_id, user_id, original_name, stored_name, size_bytes) VALUES (?, ?, ?, ?, ?)');
        $s->execute([$taskId, $userId, $originalName, $storedName, $size]);
        return (int)$this->db->lastInsertId();
    }

    public function delete(int $id): void
    {
        $this->db->prepare('DELETE FROM task_attachments WHERE id = ?')->execute([$id]);
    }
}
