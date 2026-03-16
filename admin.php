<?php
/**
 * Админ-панель News + Links System
 */

require_once 'functions.php';
require_once 'templates.php';

// Проверка установки
if (!isDatabaseInstalled()) {
    header('Location: install.php');
    exit;
}

initSession();

$db = getDb();

// Статистика
$stats = [
    'news_count' => $db->querySingle('SELECT COUNT(*) FROM news'),
    'categories_count' => $db->querySingle('SELECT COUNT(*) FROM categories'),
    'links_count' => $db->querySingle('SELECT COUNT(*) FROM links'),
    'suggestions_count' => $db->querySingle('SELECT COUNT(*) FROM suggested_links WHERE status = "pending"'),
];

// Последние новости
$newsStmt = $db->query('SELECT * FROM news ORDER BY created_at DESC LIMIT 20');
$news = [];
while ($row = $newsStmt->fetchArray(SQLITE3_ASSOC)) {
    $news[] = $row;
}

// Последние ссылки
$linkStmt = $db->query('SELECT * FROM links ORDER BY created_at DESC LIMIT 20');
$links = [];
while ($row = $linkStmt->fetchArray(SQLITE3_ASSOC)) {
    $links[] = $row;
}

// Категории
$catStmt = $db->query('SELECT * FROM categories ORDER BY sort_order ASC, id ASC');
$categories = [];
while ($row = $catStmt->fetchArray(SQLITE3_ASSOC)) {
    $categories[] = $row;
}

// Предложенные ссылки
$suggestStmt = $db->query('SELECT * FROM suggested_links WHERE status = "pending" ORDER BY created_at DESC');
$suggestions = [];
while ($row = $suggestStmt->fetchArray(SQLITE3_ASSOC)) {
    $suggestions[] = $row;
}

// Настройки
$settings = getAllSettings();

// Вывод страницы
echo Templates::adminPanel($stats, $news, $links, $categories, $suggestions, $settings);
