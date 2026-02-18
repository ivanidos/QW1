<?php
// Auto-installer script for Link Catalog
// This script will create the database and necessary tables

echo "<h1>Link Catalog Auto-Installer</h1>";

// Check if SQLite extension is available
if (!extension_loaded('pdo_sqlite')) {
    die("<p style='color: red;'>Error: SQLite PDO extension is not loaded. Please enable it in your PHP configuration.</p>");
}

echo "<p>Starting installation...</p>";

// Define database path
define('DB_PATH', 'database.sqlite');

try {
    // Create database connection
    $pdo = new PDO('sqlite:' . DB_PATH);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p>✓ Database connection established.</p>";
    
    // Create categories table
    $pdo->exec("CREATE TABLE IF NOT EXISTS categories (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL UNIQUE
    )");
    
    echo "<p>✓ Categories table created (or already exists).</p>";
    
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
    
    echo "<p>✓ Links table created (or already exists).</p>";
    
    // Insert default categories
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
    
    echo "<p>✓ Default categories inserted (or already exist).</p>";
    
    // Test database connection by fetching categories
    $stmt = $pdo->query("SELECT COUNT(*) FROM categories");
    $count = $stmt->fetchColumn();
    
    echo "<p>✓ Installation successful! Found {$count} categories in the database.</p>";
    echo "<p><strong>Next steps:</strong></p>";
    echo "<ul>";
    echo "<li>Make sure the web server has write permissions to this directory (for the SQLite database file)</li>";
    echo "<li>Delete this install.php file for security reasons</li>";
    echo "<li>Visit <a href='index.php'>your site</a> to start using the Link Catalog</li>";
    echo "</ul>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Installation failed: " . $e->getMessage() . "</p>";
}
?>