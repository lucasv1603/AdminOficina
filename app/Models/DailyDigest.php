<?php
declare(strict_types=1);

/** Arma y envía el resumen de tareas modificadas (cambios de estado, comentarios, ediciones, responsables). */
class DailyDigest
{
    private const STATUS = ['pending' => 'Pendiente', 'in_progress' => 'En progreso', 'completed' => 'Completada'];
    private const PRIORITY = ['low' => 'Baja', 'medium' => 'Media', 'high' => 'Alta', 'urgent' => 'Urgente'];

    private MailSetting $settings;
    private MailSchedule $schedules;

    public function __construct(private PDO $db, private array $mailConfig)
    {
        $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'America/Santiago');
        $offset = $tz->getOffset(new DateTimeImmutable('now', $tz));
        // Las fechas de MySQL se leen y comparan en la hora local de la oficina.
        $this->db->exec(sprintf("SET time_zone = '%s%02d:%02d'", $offset < 0 ? '-' : '+', intdiv(abs($offset), 3600), intdiv(abs($offset) % 3600, 60)));
        $this->settings = new MailSetting($db);
        $this->schedules = new MailSchedule($db);
    }

    public function tz(): DateTimeZone { return new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'America/Santiago'); }

    /** @return array{0:string,1:string} [desde, hasta]: las últimas $hours horas hasta el momento actual de MySQL. */
    public function window(int $hours): array
    {
        $hours = max(1, min(72, $hours));
        $r = $this->db->query("SELECT DATE_SUB(NOW(), INTERVAL $hours HOUR) AS since, NOW() AS until")->fetch();
        return [$r['since'], $r['until']];
    }

    /** Tareas con actividad en [$since, $until), cada una con su lista de eventos en orden cronológico. */
    public function collect(string $since, string $until): array
    {
        $events = [];
        $h = $this->db->prepare('SELECT h.task_id, h.action, h.old_value, h.new_value, h.created_at, u.name FROM task_history h JOIN users u ON u.id = h.user_id WHERE h.created_at >= ? AND h.created_at < ? ORDER BY h.created_at, h.id');
        $h->execute([$since, $until]);
        $userIds = [];
        foreach ($h->fetchAll() as $row) {
            if ($row['action'] === 'comment_added') continue; // el comentario real se toma de task_comments (con su texto)
            if ($row['action'] === 'assignees_changed') {
                foreach ([$row['old_value'], $row['new_value']] as $list) foreach (explode(',', (string)$list) as $id) if ((int)$id > 0) $userIds[(int)$id] = true;
            }
            $events[(int)$row['task_id']][] = $row;
        }
        $c = $this->db->prepare("SELECT c.task_id, 'comment' AS action, NULL AS old_value, c.comment AS new_value, c.created_at, u.name FROM task_comments c JOIN users u ON u.id = c.user_id WHERE c.created_at >= ? AND c.created_at < ? ORDER BY c.created_at, c.id");
        $c->execute([$since, $until]);
        foreach ($c->fetchAll() as $row) $events[(int)$row['task_id']][] = $row;
        if (!$events) return [];

        $names = [];
        if ($userIds) {
            $in = implode(',', array_fill(0, count($userIds), '?'));
            $s = $this->db->prepare("SELECT id, name FROM users WHERE id IN ($in)");
            $s->execute(array_keys($userIds));
            foreach ($s->fetchAll() as $u) $names[(int)$u['id']] = $u['name'];
        }

        $in = implode(',', array_fill(0, count($events), '?'));
        $t = $this->db->prepare("SELECT t.id, t.title, t.status, t.priority, t.due_date, GROUP_CONCAT(DISTINCT a.name ORDER BY a.name SEPARATOR ', ') AS assignees
            FROM tasks t LEFT JOIN task_assignees ta ON ta.task_id = t.id LEFT JOIN users a ON a.id = ta.user_id WHERE t.id IN ($in) GROUP BY t.id");
        $t->execute(array_keys($events));
        $tasks = [];
        foreach ($t->fetchAll() as $task) {
            $list = $events[(int)$task['id']];
            usort($list, fn($a, $b) => strcmp($a['created_at'], $b['created_at']));
            $task['events'] = array_map(fn($e) => ['time' => $e['created_at'], 'kind' => $e['action'], 'text' => $this->describe($e, $names)], $list);
            $task['last'] = end($list)['created_at'];
            $tasks[] = $task;
        }
        usort($tasks, fn($a, $b) => strcmp($b['last'], $a['last']));
        return $tasks;
    }

    private function describe(array $e, array $names): string
    {
        $who = $e['name'];
        $old = (string)$e['old_value'];
        $new = (string)$e['new_value'];
        switch ($e['action']) {
            case 'created': return "$who creó la tarea.";
            case 'status_changed': return "$who cambió el estado: " . (self::STATUS[$old] ?? $old) . ' → ' . (self::STATUS[$new] ?? $new) . '.';
            case 'attachment_added': return "$who adjuntó el archivo «" . self::clip($new, 120) . '».';
            case 'attachment_removed': return "$who eliminó el archivo adjunto «" . self::clip($old, 120) . '».';
            case 'comment': return "$who comentó: «" . self::clip($new, 300) . '»';
            case 'assignees_changed':
                $fmt = fn(string $csv) => ($l = array_filter(array_map(fn($id) => $names[(int)$id] ?? null, array_filter(explode(',', $csv))))) ? implode(', ', $l) : 'sin responsables';
                return "$who cambió los responsables: " . $fmt($old) . ' → ' . $fmt($new) . '.';
            case 'field_changed':
                [$label, $before] = array_pad(explode(': ', $old, 2), 2, '');
                $after = explode(': ', $new, 2)[1] ?? '';
                if ($label === 'Descripción') return "$who modificó la descripción.";
                $fix = function (string $v) use ($label) {
                    if ($label === 'Prioridad') return self::PRIORITY[$v] ?? $v;
                    if ($label === 'Vencimiento' && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m)) return "$m[3]/$m[2]/$m[1]";
                    return self::clip($v, 120);
                };
                return "$who cambió " . (['Título' => 'el título', 'Prioridad' => 'la prioridad', 'Vencimiento' => 'la fecha de vencimiento'][$label] ?? mb_strtolower($label)) . ': ' . $fix($before) . ' → ' . $fix($after) . '.';
            default: return "$who realizó un cambio (" . $e['action'] . ').';
        }
    }

    private static function clip(string $v, int $max): string
    {
        $v = trim(preg_replace('/\s+/', ' ', $v));
        return mb_strlen($v) > $max ? mb_substr($v, 0, $max - 1) . '…' : $v;
    }

    /** Tareas abiertas vencidas o que vencen hoy o mañana (para el correo de apertura). */
    public function deadlines(): array
    {
        $rows = $this->db->query(
            "SELECT t.id, t.title, t.priority, t.due_date, DATEDIFF(CURDATE(), t.due_date) AS days_late,
                    GROUP_CONCAT(DISTINCT a.name ORDER BY a.name SEPARATOR ', ') AS assignees
             FROM tasks t LEFT JOIN task_assignees ta ON ta.task_id = t.id LEFT JOIN users a ON a.id = ta.user_id AND a.is_active = 1
             WHERE t.status <> 'completed' AND t.due_date IS NOT NULL AND t.due_date <= DATE_ADD(CURDATE(), INTERVAL 1 DAY)
             GROUP BY t.id ORDER BY t.due_date, FIELD(t.priority, 'urgent', 'high', 'medium', 'low'), t.id"
        )->fetchAll();
        foreach ($rows as &$r) {
            $late = (int)$r['days_late'];
            if ($late > 0) { $r['level'] = 'late'; $r['label'] = 'Vencida hace ' . $late . ($late === 1 ? ' día' : ' días'); }
            elseif ($late === 0) { $r['level'] = 'today'; $r['label'] = 'Vence hoy'; }
            else { $r['level'] = 'tomorrow'; $r['label'] = 'Vence mañana'; }
        }
        return $rows;
    }

    /** Tareas eliminadas dentro de la ventana (vacío si aún no existe la tabla de la fase 7). */
    public function deletions(string $since, string $until): array
    {
        try {
            $s = $this->db->prepare('SELECT d.task_id, d.title, d.deleted_at, u.name FROM task_deletions d JOIN users u ON u.id = d.deleted_by WHERE d.deleted_at >= ? AND d.deleted_at < ? ORDER BY d.deleted_at');
            $s->execute([$since, $until]);
            return $s->fetchAll();
        } catch (PDOException $e) {
            return [];
        }
    }

    /** Frases del resumen ("3 tareas con cambios", "2 requieren atención"…), usadas en el asunto y en el estado. */
    private function summaryParts(array $tasks, array $attention, array $deleted): array
    {
        $parts = [];
        if ($tasks) $parts[] = count($tasks) . (count($tasks) === 1 ? ' tarea con cambios' : ' tareas con cambios');
        if ($attention) $parts[] = count($attention) . (count($attention) === 1 ? ' requiere atención' : ' requieren atención');
        if ($deleted) $parts[] = count($deleted) . (count($deleted) === 1 ? ' tarea eliminada' : ' tareas eliminadas');
        return $parts;
    }

    private static function title(string $kind): string { return $kind === 'opening' ? 'Resumen de apertura' : 'Resumen de cierre'; }

    public function subject(array $tasks, string $until, string $kind, array $attention = [], array $deleted = []): string
    {
        $date = (new DateTimeImmutable($until, $this->tz()))->format('d/m/Y');
        return self::title($kind) . " · $date · " . implode(' · ', $this->summaryParts($tasks, $attention, $deleted));
    }

    /** @return array{0:string,1:string} [html, texto plano] */
    public function render(array $tasks, string $since, string $until, string $kind = 'closing', array $attention = [], array $deleted = []): array
    {
        $e = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
        $fmt = fn(string $dt) => (new DateTimeImmutable($dt, $this->tz()))->format('d/m H:i');
        $base = rtrim((string)($this->mailConfig['app_url'] ?? ''), '/') . BASE_URL;
        $eventCount = array_sum(array_map(fn($t) => count($t['events']), $tasks));
        $colors = ['pending' => '#7b8497', 'in_progress' => '#2f80c8', 'completed' => '#25a06e'];

        $html = '<!doctype html><html lang="es"><body style="margin:0;background:#f4f6fa;font-family:Segoe UI,Arial,sans-serif;color:#172033">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6fa"><tr><td align="center" style="padding:24px 12px">'
            . '<table role="presentation" width="640" cellpadding="0" cellspacing="0" style="max-width:640px;width:100%">'
            . '<tr><td style="padding:0 4px 14px"><div style="font-size:12px;font-weight:700;letter-spacing:.08em;color:#db1c36">' . $e(APP_NAME) . '</div>'
            . '<h1 style="margin:4px 0 6px;font-size:22px">' . $e(self::title($kind)) . '</h1>'
            . '<div style="font-size:13px;color:#5b6478">Cambios entre el ' . $e($fmt($since)) . ' y el ' . $e($fmt($until)) . ($tasks ? ' · ' . count($tasks) . ' ' . (count($tasks) === 1 ? 'tarea' : 'tareas') . ' · ' . $eventCount . ' ' . ($eventCount === 1 ? 'movimiento' : 'movimientos') : ' · sin cambios en las tareas') . '</div></td></tr>';
        $text = mb_strtoupper(self::title($kind)) . " — " . APP_NAME . "\nCambios entre el " . $fmt($since) . ' y el ' . $fmt($until) . "\n";

        if ($attention) {
            $levelColor = ['late' => '#db1c36', 'today' => '#e8892b', 'tomorrow' => '#c79400'];
            $html .= '<tr><td style="padding:6px 0"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fff;border:1px solid #f0c5cb;border-left:5px solid #db1c36;border-radius:12px"><tr><td style="padding:16px 18px">'
                . '<div style="font-size:16px;font-weight:700">Requieren atención</div><div style="font-size:12px;color:#5b6478;margin:2px 0 8px">Tareas abiertas vencidas o que vencen hoy y mañana.</div>'
                . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #edf0f5">';
            $text .= "\nREQUIEREN ATENCIÓN\n";
            foreach (array_slice($attention, 0, 25) as $a) {
                $url = $base . '/tareas/ver?id=' . (int)$a['id'];
                $html .= '<tr><td width="150" valign="top" style="padding:8px 8px 0 0"><span style="display:inline-block;padding:2px 9px;border-radius:10px;background:' . $levelColor[$a['level']] . ';color:#fff;font-size:11px;font-weight:700;white-space:nowrap">' . $e($a['label']) . '</span></td>'
                    . '<td style="padding:8px 0 0;font-size:13px;line-height:1.45"><a href="' . $e($url) . '" style="color:#172033;font-weight:700;text-decoration:none">#' . (int)$a['id'] . ' · ' . $e($a['title']) . '</a>'
                    . '<div style="font-size:12px;color:#727d90">Prioridad ' . $e(self::PRIORITY[$a['priority']] ?? $a['priority']) . ' · Responsables: ' . $e($a['assignees'] ?: 'sin asignar') . '</div></td></tr>';
                $text .= '  - ' . $a['label'] . ': #' . $a['id'] . ' ' . $a['title'] . ' [' . ($a['assignees'] ?: 'sin asignar') . '] — ' . $url . "\n";
            }
            if (count($attention) > 25) {
                $more = count($attention) - 25;
                $html .= '<tr><td colspan="2" style="padding:10px 0 0;font-size:12px;color:#727d90">… y ' . $more . ' más en el tablero.</td></tr>';
                $text .= "  … y $more más en el tablero.\n";
            }
            $html .= '</table></td></tr></table></td></tr>';
        }

        foreach ($tasks as $t) {
            $url = $base . '/tareas/ver?id=' . (int)$t['id'];
            $due = $t['due_date'] ? (new DateTimeImmutable($t['due_date']))->format('d/m/Y') : 'sin fecha';
            $color = $colors[$t['status']] ?? '#7b8497';
            $html .= '<tr><td style="padding:6px 0"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fff;border:1px solid #e5e9f1;border-radius:12px"><tr><td style="padding:16px 18px">'
                . '<a href="' . $e($url) . '" style="font-size:16px;font-weight:700;color:#172033;text-decoration:none">#' . (int)$t['id'] . ' · ' . $e($t['title']) . '</a>'
                . '<div style="margin:8px 0 10px;font-size:12px;color:#5b6478"><span style="display:inline-block;padding:2px 9px;border-radius:10px;background:' . $color . ';color:#fff;font-weight:700">' . $e(self::STATUS[$t['status']] ?? $t['status']) . '</span> '
                . ' Prioridad ' . $e(self::PRIORITY[$t['priority']] ?? $t['priority']) . ' · Vence: ' . $e($due) . ' · Responsables: ' . $e($t['assignees'] ?: 'sin asignar') . '</div>'
                . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #edf0f5">';
            $text .= "\n#" . $t['id'] . ' ' . $t['title'] . ' [' . (self::STATUS[$t['status']] ?? $t['status']) . '] — ' . $url . "\n";
            foreach ($t['events'] as $ev) {
                $html .= '<tr><td width="82" valign="top" style="padding:8px 8px 0 0;font-size:12px;color:#8a93a4;white-space:nowrap">' . $e($fmt($ev['time'])) . '</td><td style="padding:8px 0 0;font-size:13px;line-height:1.45;color:#2b2f3a">' . $e($ev['text']) . '</td></tr>';
                $text .= '  - ' . $fmt($ev['time']) . '  ' . $ev['text'] . "\n";
            }
            $html .= '</table></td></tr></table></td></tr>';
        }
        if ($deleted) {
            $html .= '<tr><td style="padding:6px 0"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fff;border:1px solid #e5e9f1;border-radius:12px"><tr><td style="padding:16px 18px">'
                . '<div style="font-size:16px;font-weight:700;margin-bottom:6px">Tareas eliminadas</div><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #edf0f5">';
            $text .= "\nTAREAS ELIMINADAS\n";
            foreach ($deleted as $d) {
                $line = $d['name'] . ' eliminó la tarea #' . $d['task_id'] . ' «' . self::clip((string)$d['title'], 120) . '».';
                $html .= '<tr><td width="82" valign="top" style="padding:8px 8px 0 0;font-size:12px;color:#8a93a4;white-space:nowrap">' . $e($fmt($d['deleted_at'])) . '</td><td style="padding:8px 0 0;font-size:13px;line-height:1.45;color:#2b2f3a">' . $e($line) . '</td></tr>';
                $text .= '  - ' . $fmt($d['deleted_at']) . '  ' . $line . "\n";
            }
            $html .= '</table></td></tr></table></td></tr>';
        }

        $html .= '<tr><td style="padding:14px 4px;font-size:11px;color:#8a93a4">Correo automático de ' . $e(APP_NAME) . '. Solo incluye tareas con actividad en el periodo indicado.' . ($attention ? ' La sección "Requieren atención" muestra el estado actual.' : '') . '</td></tr></table></td></tr></table></body></html>';
        return [$html, $text];
    }

    /** Destinatarios: usuarios activos (si está marcado) más correos adicionales, sin duplicados. */
    public function recipients(array $settings): array
    {
        $out = [];
        if ((int)$settings['include_all_users'] === 1) {
            foreach ($this->db->query('SELECT name, email FROM users WHERE is_active = 1 ORDER BY name')->fetchAll() as $u) $out[strtolower($u['email'])] = [$u['email'], $u['name']];
        }
        foreach (MailSetting::parseEmails((string)$settings['extra_recipients'])[0] as $email) $out[strtolower($email)] ??= [$email, ''];
        return array_values($out);
    }

    /**
     * Envía el correo de apertura o cierre con los cambios de las últimas N horas de su programación.
     * $manual = true no marca el proceso de hoy (el envío programado sigue su curso).
     */
    public function run(string $kind, bool $manual): array
    {
        if (!isset(MailSchedule::KINDS[$kind])) return ['ok' => false, 'message' => 'Tipo de correo no válido.'];
        $label = MailSchedule::KINDS[$kind];
        if (!SmtpMailer::isConfigured($this->mailConfig)) return ['ok' => false, 'message' => 'El correo no está configurado. Completa el archivo config/mail.php.'];
        $settings = $this->settings->get();
        $schedule = $this->schedules->get($kind);
        $hours = (int)$schedule['window_hours'];
        [$since, $now] = $this->window($hours);

        $tasks = $this->collect($since, $now);
        $attention = $kind === 'opening' ? $this->deadlines() : []; // los vencimientos solo van en la apertura
        $deleted = $this->deletions($since, $now);
        $tag = $manual ? ' (envío manual)' : '';
        if (!$tasks && !$attention && !$deleted) {
            $msg = "Correo de $label: sin cambios" . ($kind === 'opening' ? ' ni tareas por vencer' : '') . " en las últimas $hours h; no se envió$tag.";
            $this->schedules->markRun($kind, $manual ? null : $now, $this->stamp($now) . ' · ' . $msg);
            return ['ok' => true, 'sent' => 0, 'message' => $msg];
        }
        $recipients = $this->recipients($settings);
        if (!$recipients) return ['ok' => false, 'message' => 'No hay destinatarios. Marca "todos los usuarios" o agrega correos.'];

        [$html, $text] = $this->render($tasks, $since, $now, $kind, $attention, $deleted);
        $subject = $this->subject($tasks, $now, $kind, $attention, $deleted);
        $mailer = new SmtpMailer($this->mailConfig);
        $sent = 0;
        $errors = [];
        foreach ($recipients as [$email, $name]) {
            try { $mailer->send($email, $name, $subject, $html, $text); $sent++; }
            catch (Throwable $ex) { $errors[] = $email . ': ' . $ex->getMessage(); }
        }
        if ($sent === 0) {
            $msg = "Correo de $label: no se pudo enviar. " . $errors[0];
            $this->schedules->markRun($kind, null, $this->stamp($now) . ' · ' . $msg);
            return ['ok' => false, 'message' => $msg];
        }
        $msg = "Correo de $label enviado a $sent " . ($sent === 1 ? 'destinatario' : 'destinatarios') . ' (' . implode(', ', $this->summaryParts($tasks, $attention, $deleted)) . ") · últimas $hours h$tag." . ($errors ? ' Fallaron: ' . count($errors) . ' (' . $errors[0] . ')' : '');
        $this->schedules->markRun($kind, $manual ? null : $now, $this->stamp($now) . ' · ' . $msg);
        return ['ok' => true, 'sent' => $sent, 'message' => $msg];
    }

    private function stamp(string $now): string { return (new DateTimeImmutable($now, $this->tz()))->format('d/m/Y H:i'); }

    /** Envío programado de un tipo: activado, pasada su hora y sin proceso hoy (salvo $force). */
    public function runScheduled(string $kind, bool $force = false): array
    {
        $label = MailSchedule::KINDS[$kind] ?? $kind;
        $s = $this->schedules->get($kind);
        if (!$force) {
            if (!(int)$s['enabled']) return ['ok' => true, 'message' => "Correo de $label: desactivado."];
            $now = new DateTimeImmutable('now', $this->tz());
            if ((int)$now->format('G') < (int)$s['send_hour']) return ['ok' => true, 'message' => "Correo de $label: aún no es la hora (" . sprintf('%02d:00', $s['send_hour']) . ').'];
            if ($s['last_run_at'] && substr((string)$s['last_run_at'], 0, 10) === $now->format('Y-m-d')) return ['ok' => true, 'message' => "Correo de $label: ya se procesó hoy."];
        }
        return $this->run($kind, false);
    }

    /** @return array<string,array> resultado de cada tipo de correo. */
    public function runAllScheduled(bool $force = false): array
    {
        $out = [];
        foreach (array_keys(MailSchedule::KINDS) as $kind) {
            try { $out[$kind] = $this->runScheduled($kind, $force); }
            catch (Throwable $e) { $out[$kind] = ['ok' => false, 'message' => 'Correo de ' . MailSchedule::KINDS[$kind] . ': ' . $e->getMessage()]; }
        }
        return $out;
    }

    public function settings(): MailSetting { return $this->settings; }
    public function schedules(): MailSchedule { return $this->schedules; }
}
