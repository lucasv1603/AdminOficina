<?php
declare(strict_types=1);

class TaskController extends Controller
{
    /** Datos del panel "Resumen diario" (solo se cargan para administradores). */
    private function digestPanelData(PDO $db): ?array
    {
        if (($_SESSION['user']['role'] ?? '') !== 'admin') return null;
        $flash = $_SESSION['digest_flash'] ?? null;
        unset($_SESSION['digest_flash']);
        $mail = require __DIR__ . '/../../config/mail.php';
        try {
            $settings = (new MailSetting($db))->get();
            $schedules = (new MailSchedule($db))->all();
        } catch (Throwable $e) {
            return ['missingTable' => true, 'flash' => $flash];
        }
        return ['settings' => $settings, 'schedules' => $schedules, 'configured' => SmtpMailer::isConfigured($mail), 'flash' => $flash];
    }

    private function pullFlash(): ?array
    {
        $flash = $_SESSION['task_flash'] ?? null;
        unset($_SESSION['task_flash']);
        return $flash;
    }

    public function index(): void
    {
        $this->requireAuth();
        $db = Database::connect();
        $users = $db->query("SELECT id, name FROM users WHERE is_active = 1 ORDER BY name")->fetchAll();
        $this->view('tasks/board', [
            'tasks' => (new Task($db))->allForBoard(), 'users' => $users,
            'notes' => (new BoardNote($db))->all(),
            'digest' => $this->digestPanelData($db), 'taskFlash' => $this->pullFlash(),
            'csrf' => Csrf::token(), 'error' => null, 'success' => isset($_GET['creada']),
        ]);
    }

    public function completed(): void
    {
        $this->requireAuth();
        $this->view('tasks/completadas', ['tasks' => (new Task(Database::connect()))->allCompleted(), 'csrf' => Csrf::token()]);
    }

    public function store(): void
    {
        $this->requireAuth();
        $this->requirePost(); Csrf::validate();
        try {
            [$data, $assignees] = $this->validatedTaskInput();
            $db = Database::connect();
            $id = (new Task($db))->create($data, (int)$_SESSION['user']['id'], $assignees);
            (new Notification($db))->createForUsers($assignees, (int)$_SESSION['user']['id'], $id, 'Te asignaron una nueva tarea.', BASE_URL . '/tareas/ver?id=' . $id);
            $this->redirect('/tareas?creada=1');
        } catch (Throwable $e) {
            error_log((string)$e);
            $this->renderBoardWithError($e instanceof InvalidArgumentException ? $e->getMessage() : 'No se pudo crear la tarea.');
        }
    }

    public function viewTask(): void
    {
        $this->requireAuth();
        $id = $this->taskIdFromQuery();
        $db = Database::connect();
        $taskModel = new Task($db);
        $task = $taskModel->find($id);
        if (!$task) { http_response_code(404); exit('Tarea no encontrada.'); }
        $assignees = (new TaskAssignee($db))->usersForTask($id);
        try { $attachments = (new TaskAttachment($db))->forTask($id); } catch (PDOException $e) { $attachments = null; } // null = falta ejecutar phase7
        $this->view('tasks/view', [
            'task' => $task, 'assignees' => $assignees, 'attachments' => $attachments, 'flash' => $this->pullFlash(),
            'canDelete' => $this->canDelete($task),
            'users' => $db->query('SELECT id, name FROM users WHERE is_active = 1 ORDER BY name')->fetchAll(),
            'comments' => (new TaskComment($db))->forTask($id),
            'history' => (new TaskHistory($db))->forTask($id), 'csrf' => Csrf::token(),
            'error' => null, 'success' => isset($_GET['actualizada']),
        ]);
    }

    public function update(): void
    {
        $this->requireAuth(); $this->requirePost(); Csrf::validate();
        $id = filter_var($_POST['task_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || $id < 1) { http_response_code(422); exit('Identificador inválido.'); }
        try {
            [$data, $assignees] = $this->validatedTaskInput();
            $db = Database::connect();
            $newIds = (new Task($db))->updateDetails((int)$id, $data, $assignees, (int)$_SESSION['user']['id']);
            (new Notification($db))->createForUsers($newIds, (int)$_SESSION['user']['id'], (int)$id, 'Te asignaron a una tarea.', BASE_URL . '/tareas/ver?id=' . $id);
            $this->redirect('/tareas/ver?id=' . $id . '&actualizada=1');
        } catch (Throwable $e) {
            error_log((string)$e);
            http_response_code($e instanceof InvalidArgumentException ? 422 : 400);
            exit($e instanceof InvalidArgumentException ? htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') : 'No se pudo actualizar la tarea.');
        }
    }

    /** Pueden eliminar una tarea los administradores y quien la creó. */
    private function canDelete(array $task): bool
    {
        $user = $_SESSION['user'] ?? [];
        return ($user['role'] ?? '') === 'admin' || (int)($user['id'] ?? 0) === (int)$task['created_by'];
    }

    public function delete(): void
    {
        $this->requireAuth(); $this->requirePost(); Csrf::validate();
        $id = filter_var($_POST['task_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || $id < 1) { http_response_code(422); exit('Identificador inválido.'); }
        $db = Database::connect();
        $task = (new Task($db))->find((int)$id);
        if (!$task) { http_response_code(404); exit('Tarea no encontrada.'); }
        if (!$this->canDelete($task)) { http_response_code(403); exit('Solo un administrador o quien creó la tarea puede eliminarla.'); }
        try {
            $files = (new Task($db))->deleteTask((int)$id, (int)$_SESSION['user']['id']);
            foreach ($files as $stored) @unlink(TaskAttachment::path($stored));
            $_SESSION['task_flash'] = ['ok' => true, 'message' => 'La tarea «' . $task['title'] . '» fue eliminada.'];
        } catch (Throwable $e) {
            error_log((string)$e);
            $_SESSION['task_flash'] = ['ok' => false, 'message' => 'No se pudo eliminar la tarea. Verifica que ejecutaste database/phase7_adjuntos_y_eliminacion.sql.'];
            $this->redirect('/tareas/ver?id=' . (int)$id);
        }
        $this->redirect('/tareas');
    }

    public function comment(): void
    {
        $this->requireAuth(); $this->requirePost(); Csrf::validate();
        $id = filter_var($_POST['task_id'] ?? null, FILTER_VALIDATE_INT);
        $comment = trim((string)($_POST['comment'] ?? ''));
        if (!$id || $id < 1 || $comment === '' || mb_strlen($comment) > 5000) { http_response_code(422); exit('Escribe un comentario de hasta 5.000 caracteres.'); }
        $db = Database::connect();
        if (!(new Task($db))->find((int)$id)) { http_response_code(404); exit('Tarea no encontrada.'); }
        (new TaskComment($db))->create((int)$id, (int)$_SESSION['user']['id'], $comment);
        (new TaskHistory($db))->add((int)$id, (int)$_SESSION['user']['id'], 'comment_added', null, 'Se agregó un comentario.');
        (new Notification($db))->createForUsers((new Task($db))->participantIds((int)$id), (int)$_SESSION['user']['id'], (int)$id, 'Hay un nuevo comentario en una tarea en la que participas.', BASE_URL . '/tareas/ver?id=' . $id);
        $this->redirect('/tareas/ver?id=' . $id . '#comentarios');
    }

    public function changeStatus(): void
    {
        $this->requireAuth(); header('Content-Type: application/json; charset=utf-8');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['ok'=>false,'message'=>'Método no permitido.']); return; }
        try {
            Csrf::validate();
            $taskId = filter_var($_POST['task_id'] ?? null, FILTER_VALIDATE_INT);
            $status = (string)($_POST['status'] ?? '');
            if (!$taskId || $taskId < 1) throw new InvalidArgumentException('Identificador de tarea no válido.');
            (new Task(Database::connect()))->changeStatus((int)$taskId, $status, (int)$_SESSION['user']['id']);
            echo json_encode(['ok'=>true,'message'=>'Estado actualizado.']);
        } catch (Throwable $e) { http_response_code($e instanceof InvalidArgumentException ? 422 : 400); echo json_encode(['ok'=>false,'message'=>$e->getMessage()]); }
    }

    private function validatedTaskInput(): array
    {
        $title = trim((string)($_POST['title'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $priority = (string)($_POST['priority'] ?? 'medium');
        $dueDate = trim((string)($_POST['due_date'] ?? ''));
        $assignees = $_POST['assignees'] ?? [];
        if (!is_array($assignees)) $assignees = [];
        $dateValid = $dueDate === '' || (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $dueDate, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1]));
        if ($title === '' || mb_strlen($title) > 180 || mb_strlen($description) > 10000 || !in_array($priority, ['low','medium','high','urgent'], true) || !$dateValid) {
            throw new InvalidArgumentException('Revisa el título, la descripción, la prioridad y la fecha de vencimiento.');
        }
        return [['title'=>$title,'description'=>$description,'priority'=>$priority,'due_date'=>$dueDate], $assignees];
    }

    private function taskIdFromQuery(): int
    {
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || $id < 1) { http_response_code(422); exit('Identificador inválido.'); }
        return (int)$id;
    }

    private function requirePost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Método no permitido.'); }
    }

    private function renderBoardWithError(string $error): void
    {
        $db = Database::connect();
        $this->view('tasks/board', ['tasks'=>(new Task($db))->allForBoard(), 'notes'=>(new BoardNote($db))->all(), 'digest'=>$this->digestPanelData($db), 'taskFlash'=>null, 'users'=>$db->query('SELECT id, name FROM users WHERE is_active = 1 ORDER BY name')->fetchAll(), 'csrf'=>Csrf::token(), 'error'=>$error, 'success'=>false]);
    }
}
