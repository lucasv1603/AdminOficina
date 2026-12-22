<?php
declare(strict_types=1);

/** Endpoints JSON de la pizarra de notas: /notas/guardar, /notas/actualizar, /notas/eliminar. */
class NoteController extends Controller
{
    public function store(): void
    {
        $this->guard();
        try {
            [$content, $color] = $this->validatedInput();
            $model = new BoardNote(Database::connect());
            $id = $model->create((int)$_SESSION['user']['id'], $content, $color);
            $this->respondNote($model->find($id), 201);
        } catch (Throwable $e) { $this->fail($e); }
    }

    public function update(): void
    {
        $this->guard();
        try {
            $model = new BoardNote(Database::connect());
            $note = $this->editableNote($model);
            [$content, $color] = $this->validatedInput();
            $model->update((int)$note['id'], $content, $color);
            $this->respondNote($model->find((int)$note['id']));
        } catch (Throwable $e) { $this->fail($e); }
    }

    public function delete(): void
    {
        $this->guard();
        try {
            $model = new BoardNote(Database::connect());
            $note = $this->editableNote($model);
            $model->delete((int)$note['id']);
            echo json_encode(['ok' => true]);
        } catch (Throwable $e) { $this->fail($e); }
    }

    private function guard(): void
    {
        $this->requireAuth();
        header('Content-Type: application/json; charset=utf-8');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['ok' => false, 'message' => 'Método no permitido.']);
            exit;
        }
        Csrf::validate();
    }

    /** Solo el autor de la nota o un administrador puede modificarla o eliminarla. */
    private function editableNote(BoardNote $model): array
    {
        $id = filter_var($_POST['note_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || $id < 1) throw new InvalidArgumentException('Identificador de nota no válido.');
        $note = $model->find((int)$id);
        if (!$note) throw new RuntimeException('La nota ya no existe.');
        $isOwner = (int)$note['user_id'] === (int)$_SESSION['user']['id'];
        if (!$isOwner && $_SESSION['user']['role'] !== 'admin') {
            http_response_code(403);
            throw new RuntimeException('Solo el autor o un administrador puede modificar esta nota.');
        }
        return $note;
    }

    private function validatedInput(): array
    {
        $content = trim((string)($_POST['content'] ?? ''));
        $color = (string)($_POST['color'] ?? 'yellow');
        if ($content === '' || mb_strlen($content) > BoardNote::MAX_LENGTH) {
            throw new InvalidArgumentException('Escribe una nota de hasta ' . BoardNote::MAX_LENGTH . ' caracteres.');
        }
        if (!in_array($color, BoardNote::COLORS, true)) throw new InvalidArgumentException('Color de nota no válido.');
        return [$content, $color];
    }

    private function respondNote(?array $note, int $status = 200): void
    {
        if (!$note) throw new RuntimeException('La nota no existe.');
        ob_start();
        require __DIR__ . '/../Views/tasks/_note.php';
        $html = ob_get_clean();
        http_response_code($status);
        echo json_encode(['ok' => true, 'html' => $html]);
    }

    private function fail(Throwable $e): void
    {
        $known = $e instanceof InvalidArgumentException || $e instanceof RuntimeException;
        if (!$known) error_log((string)$e);
        if (http_response_code() < 400) http_response_code($e instanceof InvalidArgumentException ? 422 : ($e instanceof RuntimeException ? 404 : 500));
        echo json_encode(['ok' => false, 'message' => $known ? $e->getMessage() : 'No se pudo guardar la nota.']);
    }
}
