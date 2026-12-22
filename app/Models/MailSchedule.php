<?php
declare(strict_types=1);

/** Programación de los correos de apertura y cierre (hora, horas que abarca y último resultado). */
class MailSchedule
{
    public const KINDS = ['opening' => 'apertura', 'closing' => 'cierre'];
    private const DEFAULTS = [
        'opening' => ['enabled' => 0, 'send_hour' => 8, 'window_hours' => 16, 'last_run_at' => null, 'last_status' => null],
        'closing' => ['enabled' => 0, 'send_hour' => 18, 'window_hours' => 10, 'last_run_at' => null, 'last_status' => null],
    ];

    public function __construct(private PDO $db) {}

    /** @return array<string,array> indexado por 'opening' y 'closing'. */
    public function all(): array
    {
        $out = self::DEFAULTS;
        foreach ($this->db->query('SELECT * FROM mail_schedules')->fetchAll() as $row) $out[$row['kind']] = $row + $out[$row['kind']];
        return $out;
    }

    public function get(string $kind): array { return $this->all()[$kind]; }

    public function save(string $kind, bool $enabled, int $hour, int $windowHours): void
    {
        $stmt = $this->db->prepare('INSERT INTO mail_schedules (kind, enabled, send_hour, window_hours) VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE enabled = VALUES(enabled), send_hour = VALUES(send_hour), window_hours = VALUES(window_hours)');
        $stmt->execute([$kind, (int)$enabled, max(0, min(23, $hour)), max(1, min(72, $windowHours))]);
    }

    /** $runAt = null solo actualiza el estado (envío manual o error); con fecha marca el proceso de hoy como hecho. */
    public function markRun(string $kind, ?string $runAt, string $status): void
    {
        $this->db->prepare('INSERT IGNORE INTO mail_schedules (kind) VALUES (?)')->execute([$kind]);
        if ($runAt !== null) {
            $this->db->prepare('UPDATE mail_schedules SET last_run_at = ?, last_status = ? WHERE kind = ?')->execute([$runAt, mb_substr($status, 0, 255), $kind]);
        } else {
            $this->db->prepare('UPDATE mail_schedules SET last_status = ? WHERE kind = ?')->execute([mb_substr($status, 0, 255), $kind]);
        }
    }
}
