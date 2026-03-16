<?php
/**
 * Страница просмотра новости
 */

require_once 'functions.php';
require_once 'templates.php';

// Проверка установки
if (!isDatabaseInstalled()) {
    header('Location: install.php');
    exit;
}

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: index.php');
    exit;
}

$db = getDb();

// Увеличение счётчика просмотров
incrementNewsViews($id);

// Получение новости
$stmt = $db->prepare('SELECT * FROM news WHERE id = :id');
$stmt->bindValue(':id', $id, SQLITE3_INTEGER);
$result = $stmt->execute();
$news = $result->fetchArray(SQLITE3_ASSOC);

if (!$news) {
    header('Location: index.php');
    exit;
}

// Предыдущая новость
$prevStmt = $db->prepare('SELECT id, title FROM news WHERE id < :id AND status = "published" ORDER BY id DESC LIMIT 1');
$prevStmt->bindValue(':id', $id, SQLITE3_INTEGER);
$prevNews = $prevStmt->execute()->fetchArray(SQLITE3_ASSOC);

// Следующая новость
$nextStmt = $db->prepare('SELECT id, title FROM news WHERE id > :id AND status = "published" ORDER BY id ASC LIMIT 1');
$nextStmt->bindValue(':id', $id, SQLITE3_INTEGER);
$nextNews = $nextStmt->execute()->fetchArray(SQLITE3_ASSOC);

// Популярные новости
$popularStmt = $db->query('SELECT id, title, views FROM news WHERE status = "published" ORDER BY views DESC LIMIT 5');
$popularNews = [];
while ($row = $popularStmt->fetchArray(SQLITE3_ASSOC)) {
    $popularNews[] = $row;
}

// Похожие новости
$relatedNews = [];
$words = explode(' ', $news['title']);
if (count($words) >= 2) {
    $searchWord = $words[0];
    $relatedStmt = $db->prepare('SELECT id, title, created_at FROM news WHERE id != :id AND status = "published" AND title LIKE :search ORDER BY created_at DESC LIMIT 5');
    $relatedStmt->bindValue(':id', $id, SQLITE3_INTEGER);
    $relatedStmt->bindValue(':search', '%' . $searchWord . '%', SQLITE3_TEXT);
    $relatedResult = $relatedStmt->execute();
    while ($row = $relatedResult->fetchArray(SQLITE3_ASSOC)) {
        $relatedNews[] = $row;
    }
}

// Вывод страницы
echo Templates::newsPage($news, $prevNews, $nextNews, $popularNews, $relatedNews);
