<?php
require_once '../models/Event.php';

class EventController {
    private $eventModel;
    
    public function __construct() {
        $this->eventModel = new Event();
        // Создаем таблицу при инициализации контроллера, если её нет
        $this->eventModel->createTable();
    }
    
    // Получить все мероприятия
    public function getAllEvents() {
        header('Content-Type: application/json');
        echo json_encode($this->eventModel->getAllEvents());
    }
    
    // Получить мероприятие по ID
    public function getEventById($id) {
        header('Content-Type: application/json');
        $event = $this->eventModel->getEventById($id);
        
        if ($event) {
            echo json_encode($event);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Мероприятие не найдено']);
        }
    }
    
    // Добавить новое мероприятие
    public function addEvent() {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if ($this->eventModel->addEvent(
            $input['title'],
            $input['description'],
            $input['date_event'],
            $input['location'],
            $input['image_url'] ?? null
        )) {
            http_response_code(201);
            echo json_encode(['message' => 'Мероприятие успешно добавлено']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Ошибка при добавлении мероприятия']);
        }
    }
    
    // Обновить мероприятие
    public function updateEvent($id) {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if ($this->eventModel->updateEvent(
            $id,
            $input['title'],
            $input['description'],
            $input['date_event'],
            $input['location'],
            $input['image_url'] ?? null
        )) {
            http_response_code(200);
            echo json_encode(['message' => 'Мероприятие успешно обновлено']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Ошибка при обновлении мероприятия']);
        }
    }
    
    // Удалить мероприятие
    public function deleteEvent($id) {
        if ($this->eventModel->deleteEvent($id)) {
            http_response_code(200);
            echo json_encode(['message' => 'Мероприятие успешно удалено']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Ошибка при удалении мероприятия']);
        }
    }
}