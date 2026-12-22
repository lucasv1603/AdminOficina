USE taskmanager_office;

-- Requiere haber ejecutado antes phase5_resumen_diario.sql.
-- Dos correos programables: "opening" (apertura) y "closing" (cierre), cada uno con su hora y su ventana de horas.
CREATE TABLE IF NOT EXISTS mail_schedules (
    kind ENUM('opening','closing') NOT NULL PRIMARY KEY,
    enabled TINYINT(1) NOT NULL DEFAULT 0,
    send_hour TINYINT UNSIGNED NOT NULL DEFAULT 8,
    window_hours SMALLINT UNSIGNED NOT NULL DEFAULT 16,
    last_run_at DATETIME NULL,
    last_status VARCHAR(255) NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- El resumen diario que ya tenías pasa a ser el correo de cierre (misma hora y mismo estado de activación).
INSERT IGNORE INTO mail_schedules (kind, enabled, send_hour, window_hours, last_run_at, last_status)
SELECT 'closing', enabled, send_hour, 10, last_run_at, last_status FROM mail_settings WHERE id = 1;

-- Valores por defecto (no sobrescriben lo que ya exista): apertura 08:00 con las últimas 16 h; cierre 18:00 con las últimas 10 h.
INSERT IGNORE INTO mail_schedules (kind, enabled, send_hour, window_hours) VALUES ('opening', 0, 8, 16), ('closing', 0, 18, 10);
