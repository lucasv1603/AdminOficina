<?php
declare(strict_types=1);

/** Subida, descarga y eliminación de archivos adjuntos de las tareas. */
class AttachmentController extends Controller
{
    private function flash(?int $taskId, bool $ok, string $message): never
    {
        $_SESSION['task_flash'] = ['ok' => $ok, 'message' => $message];
        $this->redirect($taskId ? '/tareas/ver?id=' . $taskId . '#adjuntos' : '/tareas');
    }

    private function requirePost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Método no permitido.'); }
    }

    public function upload(): void
    {
        $this->requireAuth();
        $this->requirePost();
        // Si el total enviado supera post_max_size, PHP descarta todo el formulario.
        if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0 && !$_POST && !$_FILES) {
            $this->flash(null, false, 'Los archivos superan el tamaño máximo que acepta el servidor (' . ini_get('post_max_size') . '). No se subió nada.');
        }
        Csrf::validate();
        $taskId = filter_var($_POST['task_id'] ?? null, FILTER_VALIDATE_INT);
        $db = Database::connect();
        if (!$taskId || $taskId < 1 || !(new Task($db))->find((int)$taskId)) { http_response_code(404); exit('Tarea no encontrada.'); }
        $taskId = (int)$taskId;
        $userId = (int)$_SESSION['user']['id'];
        $model = new TaskAttachment($db);

        // Normaliza $_FILES['files'] (varios archivos) a una lista de archivos.
        $files = [];
        foreach ((array)($_FILES['files']['name'] ?? []) as $i => $name) {
            if (($_FILES['files']['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
            $files[] = ['name' => (string)$name, 'tmp' => $_FILES['files']['tmp_name'][$i], 'error' => $_FILES['files']['error'][$i], 'size' => (int)$_FILES['files']['size'][$i]];
        }
        if (!$files) $this->flash($taskId, false, 'Selecciona al menos un archivo.');
        if (count($files) > TaskAttachment::MAX_PER_UPLOAD) $this->flash($taskId, false, 'Puedes subir hasta ' . TaskAttachment::MAX_PER_UPLOAD . ' archivos a la vez.');
        if ($model->countForTask($taskId) + count($files) > TaskAttachment::MAX_PER_TASK) $this->flash($taskId, false, 'Una tarea admite hasta ' . TaskAttachment::MAX_PER_TASK . ' archivos adjuntos.');

        $dir = TaskAttachment::directory();
        if (!is_dir($dir) && !@mkdir($dir, 0775, true)) $this->flash($taskId, false, 'No se pudo crear la carpeta de archivos (storage/adjuntos).');
        if (!is_writable($dir)) $this->flash($taskId, false, 'La carpeta storage/adjuntos no tiene permisos de escritura.');

        $saved = [];
        $errors = [];
        foreach ($files as $f) {
            $name = mb_substr(trim(preg_replace('/[\x00-\x1F\x7F\\\\\/]+/u', '', $f['name'])), -200);
            $label = '«' . ($name !== '' ? $name : 'archivo') . '»';
            if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $f['size'] > TaskAttachment::maxBytes()) { $errors[] = "$label supera el máximo de " . TaskAttachment::formatSize(TaskAttachment::maxBytes()) . '.'; continue; }
            if ($f['error'] !== UPLOAD_ERR_OK) { $errors[] = "No se pudo subir $label."; continue; }
            if ($f['size'] === 0) { $errors[] = "$label está vacío."; continue; }
            $ext = TaskAttachment::extension($name);
            if (!isset(TaskAttachment::TYPES[$ext])) { $errors[] = "$label: tipo de archivo no permitido."; continue; }
            if (in_array($ext, TaskAttachment::IMAGES, true) && @getimagesize($f['tmp']) === false) { $errors[] = "$label no es una imagen válida."; continue; }
            if (!is_uploaded_file($f['tmp'])) { $errors[] = "No se pudo subir $label."; continue; }
            $stored = bin2hex(random_bytes(20));
            if (!move_uploaded_file($f['tmp'], TaskAttachment::path($stored))) { $errors[] = "No se pudo guardar $label."; continue; }
            @chmod(TaskAttachment::path($stored), 0640);
            try {
                $model->create($taskId, $userId, $name, $stored, $f['size']);
                (new TaskHistory($db))->add($taskId, $userId, 'attachment_added', null, $name);
                $saved[] = $name;
            } catch (Throwable $e) {
                @unlink(TaskAttachment::path($stored));
                error_log((string)$e);
                $errors[] = "No se pudo registrar $label.";
            }
        }
        if ($saved) {
            (new Notification($db))->createForUsers((new Task($db))->participantIds($taskId), $userId, $taskId, 'Se adjuntó un archivo en una tarea en la que participas.', BASE_URL . '/tareas/ver?id=' . $taskId . '#adjuntos');
        }
        $msg = $saved ? (count($saved) === 1 ? 'Archivo adjuntado.' : count($saved) . ' archivos adjuntados.') : 'No se adjuntó ningún archivo.';
        if ($errors) $msg .= ' ' . implode(' ', $errors);
        $this->flash($taskId, (bool)$saved, $msg);
    }

    public function download(): void
    {
        $this->requireAuth();
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        $att = $id ? (new TaskAttachment(Database::connect()))->find((int)$id) : null;
        $path = $att ? TaskAttachment::path($att['stored_name']) : '';
        if (!$att || !is_file($path)) { http_response_code(404); exit('El archivo ya no está disponible.'); }

        $ext = TaskAttachment::extension($att['original_name']);
        $inline = in_array($ext, TaskAttachment::INLINE, true) && ($_GET['ver'] ?? '') === '1';
        $ascii = preg_replace('/[^A-Za-z0-9._-]+/', '_', $att['original_name']) ?: 'archivo';
        header('Content-Type: ' . (TaskAttachment::TYPES[$ext] ?? 'application/octet-stream'));
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($att['original_name']));
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=0');
        session_write_close();
        while (ob_get_level() > 0) ob_end_clean();
        readfile($path);
    }

    public function delete(): void
    {
        $this->requireAuth();
        $this->requirePost();
        Csrf::validate();
        $db = Database::connect();
        $model = new TaskAttachment($db);
        $id = filter_var($_POST['attachment_id'] ?? null, FILTER_VALIDATE_INT);
        $att = $id ? $model->find((int)$id) : null;
        if (!$att) { http_response_code(404); exit('El archivo no existe.'); }
        $user = $_SESSION['user'];
        if ($user['role'] !== 'admin' && (int)$user['id'] !== (int)$att['user_id']) { http_response_code(403); exit('Solo quien subió el archivo o un administrador puede eliminarlo.'); }
        $model->delete((int)$att['id']);
        @unlink(TaskAttachment::path($att['stored_name']));
        (new TaskHistory($db))->add((int)$att['task_id'], (int)$user['id'], 'attachment_removed', $att['original_name'], null);
        $this->flash((int)$att['task_id'], true, 'Archivo «' . $att['original_name'] . '» eliminado.');
    }
}
