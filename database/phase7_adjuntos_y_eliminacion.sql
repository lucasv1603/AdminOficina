USE taskmanager_office;

-- Archivos adjuntos de las tareas (el archivo físico vive en storage/adjuntos, fuera de la carpeta pública).
CREATE TABLE IF NOT EXISTS task_attachments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    task_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    stored_name CHAR(40) NOT NULL,
    size_bytes INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_attachments_task FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
    CONSTRAINT fk_attachments_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    UNIQUE KEY uq_attachments_stored (stored_name),
    INDEX idx_attachments_task (task_id)
) ENGINE=InnoDB;

-- Registro de tareas eliminadas (para informarlas en los correos de apertura y cierre).
CREATE TABLE IF NOT EXISTS task_deletions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    task_id INT UNSIGNED NOT NULL,
    title VARCHAR(180) NOT NULL,
    deleted_by INT UNSIGNED NOT NULL,
    deleted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_deletions_user FOREIGN KEY (deleted_by) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_deletions_at (deleted_at)
) ENGINE=InnoDB;
