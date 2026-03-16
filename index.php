<?php
/**
 * Главная страница News + Links System
 */

require_once 'functions.php';
require_once 'templates.php';

// Проверка установки
if (!isDatabaseInstalled()) {
    header('Location: install.php');
    exit;
}

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 9;

$db = getDb();

// Получение новостей
$totalNews = $db->querySingle('SELECT COUNT(*) FROM news WHERE status = "published"');
$pagination = getPagination($totalNews, $perPage, $page);

$stmt = $db->prepare('SELECT * FROM news WHERE status = "published" ORDER BY created_at DESC LIMIT :limit OFFSET :offset');
$stmt->bindValue(':limit', $perPage, SQLITE3_INTEGER);
$stmt->bindValue(':offset', $pagination['offset'], SQLITE3_INTEGER);
$result = $stmt->execute();

$news = [];
while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $news[] = $row;
}

// Получение категорий с ссылками
$catStmt = $db->query('SELECT * FROM categories ORDER BY sort_order ASC, id ASC');
$categories = [];
while ($row = $catStmt->fetchArray(SQLITE3_ASSOC)) {
    $categories[] = $row;
}

$categoriesWithLinks = [];
foreach ($categories as $cat) {
    $linkStmt = $db->prepare('SELECT * FROM links WHERE category_id = :category_id ORDER BY sort_order ASC, clicks DESC');
    $linkStmt->bindValue(':category_id', $cat['id'], SQLITE3_INTEGER);
    $linkResult = $linkStmt->execute();
    
    $links = [];
    while ($link = $linkResult->fetchArray(SQLITE3_ASSOC)) {
        $links[] = $link;
    }
    
    $cat['links'] = $links;
    $categoriesWithLinks[] = $cat;
}

// Вывод страницы
echo Templates::homePage($news, $pagination, $categoriesWithLinks);
