<?php
require_once '../controllers/EventController.php';

// Получение метода запроса и URI
$method = $_SERVER['REQUEST_METHOD'];
$request_uri = $_SERVER['REQUEST_URI'];

// Убираем возможные параметры из URI и получаем путь
$path = parse_url($request_uri, PHP_URL_PATH);
$path_parts = explode('/', trim($path, '/'));
$resource = $path_parts[count($path_parts) - 2] ?? '';
$id = $path_parts[count($path_parts) - 1] ?? '';

// Инициализируем контроллер
$controller = new EventController();

// Роутинг
if ($resource === 'events') {
    if ($method === 'GET' && is_numeric($id)) {
        // GET /events/{id}
        $controller->getEventById($id);
    } elseif ($method === 'GET' && $id === '') {
        // GET /events
        $controller->getAllEvents();
    } elseif ($method === 'POST' && $id === '') {
        // POST /events
        $controller->addEvent();
    } elseif ($method === 'PUT' && is_numeric($id)) {
        // PUT /events/{id}
        $controller->updateEvent($id);
    } elseif ($method === 'DELETE' && is_numeric($id)) {
        // DELETE /events/{id}
        $controller->deleteEvent($id);
    } else {
        http_response_code(405);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Метод не разрешен']);
    }
} else {
    http_response_code(404);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Ресурс не найден']);
}