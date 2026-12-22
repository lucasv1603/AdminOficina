USE taskmanager_office;

-- Pizarra de notas (post-it) del tablero Kanban.
CREATE TABLE IF NOT EXISTS board_notes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    content VARCHAR(600) NOT NULL,
    color ENUM('yellow','pink','blue','green','orange') NOT NULL DEFAULT 'yellow',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_board_notes_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_board_notes_created (created_at)
) ENGINE=InnoDB;

-- Actualiza los enlaces de notificaciones existentes a las nuevas rutas en español.
-- (Es opcional: el sistema también redirige automáticamente las rutas antiguas.)
UPDATE notifications SET url = REPLACE(url, '/tasks/view', '/tareas/ver') WHERE url LIKE '%/tasks/view%';
