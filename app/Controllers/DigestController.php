<?php
declare(strict_types=1);

/** Configuración, vista previa y envío manual de los correos de apertura y cierre (solo administradores). */
class DigestController extends Controller
{
    private function digest(): DailyDigest
    {
        $config = require __DIR__ . '/../../config/mail.php';
        return new DailyDigest(Database::connect(), $config);
    }

    private function flash(bool $ok, string $message): never
    {
        $_SESSION['digest_flash'] = ['ok' => $ok, 'message' => $message];
        $this->redirect('/tareas#resumen');
    }

    /** Traduce el tipo recibido ("apertura" / "cierre") al valor interno. */
    private function kind(?string $value): string
    {
        $kind = array_search((string)$value, MailSchedule::KINDS, true);
        if ($kind === false) { http_response_code(400); exit('Tipo de correo no válido.'); }
        return $kind;
    }

    public function save(): void
    {
        $this->requireAdmin();
        Csrf::validate();
        [$valid, $invalid] = MailSetting::parseEmails((string)($_POST['extra_recipients'] ?? ''));
        if ($invalid) $this->flash(false, 'Correos no válidos: ' . implode(', ', array_slice($invalid, 0, 5)) . '. No se guardaron los cambios.');
        $includeAll = isset($_POST['include_all_users']);

        $schedules = [];
        foreach (MailSchedule::KINDS as $kind => $label) {
            $prefix = $kind === 'opening' ? 'open' : 'close';
            $hour = filter_var($_POST["{$prefix}_hour"] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 23]]);
            $window = filter_var($_POST["{$prefix}_window"] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 72]]);
            if ($hour === false) $this->flash(false, "La hora del correo de $label no es válida.");
            if ($window === false) $this->flash(false, "Las horas a incluir en el correo de $label deben estar entre 1 y 72.");
            $schedules[$kind] = [isset($_POST["{$prefix}_enabled"]), (int)$hour, (int)$window];
        }
        $anyEnabled = array_filter($schedules, fn($s) => $s[0]);
        if ($anyEnabled && !$includeAll && !$valid) $this->flash(false, 'Para activar un envío debes marcar "todos los usuarios" o agregar al menos un correo.');

        $digest = $this->digest();
        $digest->settings()->saveRecipients($includeAll, implode("\n", $valid));
        foreach ($schedules as $kind => [$enabled, $hour, $window]) $digest->schedules()->save($kind, $enabled, $hour, $window);
        $this->flash(true, 'Configuración de los correos guardada.');
    }

    public function send(): void
    {
        $this->requireAdmin();
        Csrf::validate();
        $kind = $this->kind($_POST['tipo'] ?? null);
        set_time_limit(120);
        try {
            $result = $this->digest()->run($kind, true);
        } catch (Throwable $e) {
            $result = ['ok' => false, 'message' => 'No se pudo enviar el correo: ' . $e->getMessage()];
        }
        $this->flash($result['ok'], $result['message']);
    }

    public function preview(): void
    {
        $this->requireAdmin();
        $kind = $this->kind($_GET['tipo'] ?? 'cierre');
        $digest = $this->digest();
        $hours = (int)$digest->schedules()->get($kind)['window_hours'];
        [$since, $now] = $digest->window($hours);
        $tasks = $digest->collect($since, $now);
        $attention = $kind === 'opening' ? $digest->deadlines() : [];
        $deleted = $digest->deletions($since, $now);
        header('Content-Type: text/html; charset=utf-8');
        header('X-Robots-Tag: noindex');
        if (!$tasks && !$attention && !$deleted) {
            echo '<!doctype html><meta charset="utf-8"><title>Vista previa</title><body style="font-family:Segoe UI,Arial,sans-serif;padding:40px;color:#172033"><h2>No hay novedades en las últimas ' . $hours . ' horas.</h2><p>Si no hay cambios' . ($kind === 'opening' ? ' ni tareas por vencer' : '') . ', el sistema no envía el correo de ' . MailSchedule::KINDS[$kind] . '.</p>';
            return;
        }
        [$html] = $digest->render($tasks, $since, $now, $kind, $attention, $deleted);
        echo $html;
    }
}
