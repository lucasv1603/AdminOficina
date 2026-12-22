USE taskmanager_office;

-- Configuración del resumen diario por correo (una sola fila, id = 1).
CREATE TABLE IF NOT EXISTS mail_settings (
    id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    enabled TINYINT(1) NOT NULL DEFAULT 0,
    send_hour TINYINT UNSIGNED NOT NULL DEFAULT 18,
    include_all_users TINYINT(1) NOT NULL DEFAULT 1,
    extra_recipients TEXT NULL,
    last_run_at DATETIME NULL,
    last_status VARCHAR(255) NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT IGNORE INTO mail_settings (id) VALUES (1);
