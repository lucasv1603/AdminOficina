<?php
declare(strict_types=1);
/**
 * Envía los correos programados de APERTURA y CIERRE. Pensado para el Programador de tareas de Windows (o cron).
 * Se puede ejecutar cada hora: cada correo se envía solo si está activado, ya pasó su hora configurada en el tablero
 * y todavía no se procesó hoy.
 *
 *   C:\xampp\php\php.exe C:\xampp\htdocs\AdminOficina\scripts\enviar_resumen_diario.php
 *   ... enviar_resumen_diario.php --forzar     (procesa ahora ambos correos, ignorando hora y activación)
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("Solo consola.\n"); }
require_once __DIR__ . '/../config/config.php';
foreach (['Database', 'SmtpMailer'] as $c) require_once __DIR__ . "/../app/Core/$c.php";
foreach (['MailSetting', 'MailSchedule', 'DailyDigest'] as $c) require_once __DIR__ . "/../app/Models/$c.php";
date_default_timezone_set(APP_TIMEZONE);
try {
    $digest = new DailyDigest(Database::connect(), require __DIR__ . '/../config/mail.php');
    $failed = false;
    foreach ($digest->runAllScheduled(in_array('--forzar', $argv ?? [], true)) as $result) {
        echo '[' . date('Y-m-d H:i:s') . '] ' . $result['message'] . "\n";
        $failed = $failed || !$result['ok'];
    }
    exit($failed ? 1 : 0);
} catch (Throwable $e) {
    fwrite(STDERR, '[' . date('Y-m-d H:i:s') . '] Error: ' . $e->getMessage() . "\n");
    exit(1);
}
