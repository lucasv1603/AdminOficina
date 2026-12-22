<?php
declare(strict_types=1);

class MailSetting
{
    public function __construct(private PDO $db) {}

    public function get(): array
    {
        $this->db->exec('INSERT IGNORE INTO mail_settings (id) VALUES (1)');
        $row = $this->db->query('SELECT * FROM mail_settings WHERE id = 1')->fetch();
        return $row + ['enabled' => 0, 'send_hour' => 18, 'include_all_users' => 1, 'extra_recipients' => '', 'last_run_at' => null, 'last_status' => null];
    }

    /** Destinatarios compartidos por los correos de apertura y cierre. */
    public function saveRecipients(bool $includeAll, string $extraRecipients): void
    {
        $stmt = $this->db->prepare('UPDATE mail_settings SET include_all_users = ?, extra_recipients = ? WHERE id = 1');
        $stmt->execute([(int)$includeAll, $extraRecipients !== '' ? $extraRecipients : null]);
    }

    /** Separa por coma, punto y coma, espacios o saltos de línea. Devuelve [válidos, inválidos]. */
    public static function parseEmails(string $raw): array
    {
        $valid = [];
        $invalid = [];
        foreach (preg_split('/[\s,;]+/', trim($raw), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $item) {
            if (filter_var($item, FILTER_VALIDATE_EMAIL)) $valid[strtolower($item)] = $item; else $invalid[] = $item;
        }
        return [array_values($valid), $invalid];
    }
}
