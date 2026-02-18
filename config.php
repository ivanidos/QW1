<?php
// Database configuration
define('DB_PATH', 'database.sqlite');

// Create database connection
try {
    $pdo = new PDO('sqlite:' . DB_PATH);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Initialize database tables if they don't exist
function initializeDatabase() {
    global $pdo;
    
    // Create categories table
    $pdo->exec("CREATE TABLE IF NOT EXISTS categories (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL UNIQUE
    )");
    
    // Create links table
    $pdo->exec("CREATE TABLE IF NOT EXISTS links (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        title TEXT NOT NULL,
        url TEXT NOT NULL,
        description TEXT,
        additional_info TEXT,
        favicon_url TEXT,
        category_id INTEGER,
        FOREIGN KEY (category_id) REFERENCES categories (id)
    )");
    
    // Insert default categories if they don't exist
    $default_categories = [
        'Обучение',
        'Работа с графикой', 
        'Работа с текстом',
        'Создание презентаций',
        'Нейросети',
        'Разработка',
        'Другое'
    ];
    
    foreach ($default_categories as $category) {
        try {
            $stmt = $pdo->prepare("INSERT OR IGNORE INTO categories (name) VALUES (?)");
            $stmt->execute([$category]);
        } catch (Exception $e) {
            // Ignore duplicate key errors
        }
    }
}

initializeDatabase();
?>