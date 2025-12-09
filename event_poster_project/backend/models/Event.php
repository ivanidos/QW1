<?php
require_once '../config/database.php';

class Event {
    private $pdo;
    
    public function __construct() {
        $this->pdo = connectDB();
    }
    
    // Получить все мероприятия
    public function getAllEvents() {
        $stmt = $this->pdo->query("SELECT * FROM events ORDER BY date_event DESC");
        return $stmt->fetchAll();
    }
    
    // Получить мероприятие по ID
    public function getEventById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM events WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    
    // Добавить новое мероприятие
    public function addEvent($title, $description, $date_event, $location, $image_url = null) {
        $stmt = $this->pdo->prepare("INSERT INTO events (title, description, date_event, location, image_url) VALUES (?, ?, ?, ?, ?)");
        return $stmt->execute([$title, $description, $date_event, $location, $image_url]);
    }
    
    // Обновить мероприятие
    public function updateEvent($id, $title, $description, $date_event, $location, $image_url = null) {
        if ($image_url) {
            $stmt = $this->pdo->prepare("UPDATE events SET title = ?, description = ?, date_event = ?, location = ?, image_url = ? WHERE id = ?");
            return $stmt->execute([$title, $description, $date_event, $location, $image_url, $id]);
        } else {
            $stmt = $this->pdo->prepare("UPDATE events SET title = ?, description = ?, date_event = ?, location = ? WHERE id = ?");
            return $stmt->execute([$title, $description, $date_event, $location, $id]);
        }
    }
    
    // Удалить мероприятие
    public function deleteEvent($id) {
        $stmt = $this->pdo->prepare("DELETE FROM events WHERE id = ?");
        return $stmt->execute([$id]);
    }
    
    // Создать таблицу мероприятий, если она не существует
    public function createTable() {
        $sql = "CREATE TABLE IF NOT EXISTS events (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            description TEXT NOT NULL,
            date_event DATETIME NOT NULL,
            location VARCHAR(255) NOT NULL,
            image_url VARCHAR(500),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        
        $this->pdo->exec($sql);
    }
}