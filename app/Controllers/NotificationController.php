<?php
declare(strict_types=1);

class NotificationController extends Controller
{
    public function index(): void
    {
        $this->requireAuth();
        $db = Database::connect();
        $this->view('notifications/index', ['notifications'=>(new Notification($db))->forUser((int)$_SESSION['user']['id']), 'csrf'=>Csrf::token()]);
    }

    public function read(): void
    {
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Método no permitido.'); }
        Csrf::validate();
        $userId = (int)$_SESSION['user']['id'];
        $db = Database::connect();
        $model = new Notification($db);
        if (($_POST['all'] ?? '') === '1') {
            $model->markAllRead($userId);
            $this->redirect('/notificaciones');
        }
        $id = filter_var($_POST['notification_id'] ?? null, FILTER_VALIDATE_INT);
        if ($id && $id > 0) $model->markRead((int)$id, $userId);
        $url = (string)($_POST['url'] ?? '');
        // Solo se admiten destinos internos de la aplicación.
        if (str_starts_with($url, BASE_URL . '/')) { header('Location: ' . $url); exit; }
        $this->redirect('/notificaciones');
    }
}
