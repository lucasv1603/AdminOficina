<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';
$isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_name(SESSION_NAME);
session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$isHttps,'httponly'=>true,'samesite'=>'Lax']);
session_start();
spl_autoload_register(function(string $class): void {
    foreach ([__DIR__.'/../app/Core/', __DIR__.'/../app/Models/', __DIR__.'/../app/Controllers/'] as $folder) {
        $file = $folder.$class.'.php';
        if (is_file($file)) { require_once $file; return; }
    }
});
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$basePath = rtrim(BASE_URL, '/');
if ($basePath !== '' && str_starts_with($path, $basePath)) $path = substr($path, strlen($basePath));
$path = '/'.trim($path, '/');
// Rutas en español: ruta => [Controlador, método].
$routes = [
    '/' => ['DashboardController', 'index'],
    '/panel' => ['DashboardController', 'index'],
    '/iniciar-sesion' => ['AuthController', 'login'],
    '/cerrar-sesion' => ['AuthController', 'logout'],
    '/usuarios' => ['UserController', 'index'],
    '/usuarios/guardar' => ['UserController', 'store'],
    '/usuarios/cambiar-estado' => ['UserController', 'toggle'],
    '/tareas' => ['TaskController', 'index'],
    '/tareas/completadas' => ['TaskController', 'completed'],
    '/tareas/guardar' => ['TaskController', 'store'],
    '/tareas/estado' => ['TaskController', 'changeStatus'],
    '/tareas/ver' => ['TaskController', 'viewTask'],
    '/tareas/actualizar' => ['TaskController', 'update'],
    '/tareas/comentar' => ['TaskController', 'comment'],
    '/tareas/eliminar' => ['TaskController', 'delete'],
    '/adjuntos/subir' => ['AttachmentController', 'upload'],
    '/adjuntos/descargar' => ['AttachmentController', 'download'],
    '/adjuntos/eliminar' => ['AttachmentController', 'delete'],
    '/notificaciones' => ['NotificationController', 'index'],
    '/notificaciones/leer' => ['NotificationController', 'read'],
    '/notas/guardar' => ['NoteController', 'store'],
    '/notas/actualizar' => ['NoteController', 'update'],
    '/notas/eliminar' => ['NoteController', 'delete'],
    '/resumen/guardar' => ['DigestController', 'save'],
    '/resumen/enviar' => ['DigestController', 'send'],
    '/resumen/vista-previa' => ['DigestController', 'preview'],
];

// Rutas antiguas en inglés → su equivalente en español (enlaces guardados, notificaciones previas, pestañas abiertas).
$legacyRoutes = [
    '/dashboard' => '/panel',
    '/login' => '/iniciar-sesion',
    '/logout' => '/cerrar-sesion',
    '/users' => '/usuarios',
    '/users/store' => '/usuarios/guardar',
    '/users/toggle' => '/usuarios/cambiar-estado',
    '/tasks' => '/tareas',
    '/tasks/store' => '/tareas/guardar',
    '/tasks/status' => '/tareas/estado',
    '/tasks/view' => '/tareas/ver',
    '/tasks/update' => '/tareas/actualizar',
    '/tasks/comment' => '/tareas/comentar',
    '/notifications' => '/notificaciones',
    '/notifications/read' => '/notificaciones/leer',
];

try {
    if (isset($legacyRoutes[$path])) {
        // 301 para GET; 307 conserva el método y el cuerpo de un POST enviado desde una página antigua.
        $query = (string)($_SERVER['QUERY_STRING'] ?? '');
        header('Location: ' . BASE_URL . $legacyRoutes[$path] . ($query !== '' ? '?' . $query : ''), true, $_SERVER['REQUEST_METHOD'] === 'GET' ? 301 : 307);
        exit;
    }
    if (isset($routes[$path])) {
        [$controller, $action] = $routes[$path];
        (new $controller())->$action();
    } else {
        http_response_code(404);
        echo 'Página no encontrada.';
    }
} catch (Throwable $e) {
    error_log((string)$e);
    http_response_code(500);
    echo 'Ocurrió un error interno. Revisa el registro de errores de PHP.';
}
