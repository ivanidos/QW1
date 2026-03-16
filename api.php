<?php
/**
 * API для News + Links System
 * Единая точка входа для всех AJAX-запросов и служебных действий
 */

require_once 'functions.php';
require_once 'templates.php';

initSession();
header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// Проверка доступа
if (!checkApiAccess($action)) {
    jsonResponse(['success' => false, 'message' => 'Доступ запрещён'], 403);
}

try {
    switch ($action) {
        // ==================== ПУБЛИЧНЫЕ ДЕЙСТВИЯ ====================
        
        case 'get_news':
            $page = max(1, (int)($_GET['page'] ?? 1));
            $perPage = 9;
            
            $db = getDb();
            $total = $db->querySingle('SELECT COUNT(*) FROM news WHERE status = "published"');
            $pagination = getPagination($total, $perPage, $page);
            
            $stmt = $db->prepare('SELECT * FROM news WHERE status = "published" ORDER BY created_at DESC LIMIT :limit OFFSET :offset');
            $stmt->bindValue(':limit', $perPage, SQLITE3_INTEGER);
            $stmt->bindValue(':offset', $pagination['offset'], SQLITE3_INTEGER);
            $result = $stmt->execute();
            
            $news = [];
            while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
                $news[] = $row;
            }
            
            jsonResponse(['success' => true, 'news' => $news, 'pagination' => $pagination]);
            break;
        
        case 'get_news_detail':
            $id = (int)($_GET['id'] ?? 0);
            if (!$id) {
                jsonResponse(['success' => false, 'message' => 'Новость не найдена'], 404);
            }
            
            incrementNewsViews($id);
            
            $db = getDb();
            $stmt = $db->prepare('SELECT * FROM news WHERE id = :id');
            $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
            $result = $stmt->execute();
            $news = $result->fetchArray(SQLITE3_ASSOC);
            
            if (!$news) {
                jsonResponse(['success' => false, 'message' => 'Новость не найдена'], 404);
            }
            
            // Предыдущая/следующая новость
            $prevStmt = $db->prepare('SELECT id, title FROM news WHERE id < :id AND status = "published" ORDER BY id DESC LIMIT 1');
            $prevStmt->bindValue(':id', $id, SQLITE3_INTEGER);
            $prevNews = $prevStmt->execute()->fetchArray(SQLITE3_ASSOC);
            
            $nextStmt = $db->prepare('SELECT id, title FROM news WHERE id > :id AND status = "published" ORDER BY id ASC LIMIT 1');
            $nextStmt->bindValue(':id', $id, SQLITE3_INTEGER);
            $nextNews = $nextStmt->execute()->fetchArray(SQLITE3_ASSOC);
            
            // Популярные новости
            $popularStmt = $db->query('SELECT id, title, views FROM news WHERE status = "published" ORDER BY views DESC LIMIT 5');
            $popularNews = [];
            while ($row = $popularStmt->fetchArray(SQLITE3_ASSOC)) {
                $popularNews[] = $row;
            }
            
            // Похожие новости (по первым словам заголовка)
            $words = explode(' ', $news['title']);
            $relatedNews = [];
            if (count($words) >= 2) {
                $searchWord = $words[0];
                $relatedStmt = $db->prepare('SELECT id, title, created_at FROM news WHERE id != :id AND status = "published" AND title LIKE :search ORDER BY created_at DESC LIMIT 5');
                $relatedStmt->bindValue(':id', $id, SQLITE3_INTEGER);
                $relatedStmt->bindValue(':search', '%' . $searchWord . '%', SQLITE3_TEXT);
                while ($row = $relatedStmt->execute()->fetchArray(SQLITE3_ASSOC)) {
                    $relatedNews[] = $row;
                }
            }
            
            jsonResponse([
                'success' => true,
                'news' => $news,
                'prevNews' => $prevNews,
                'nextNews' => $nextNews,
                'popularNews' => $popularNews,
                'relatedNews' => $relatedNews
            ]);
            break;
        
        case 'search':
            $q = trim($_GET['q'] ?? '');
            if (strlen($q) < 2) {
                jsonResponse(['success' => true, 'results' => []]);
            }
            
            $db = getDb();
            $stmt = $db->prepare('
                SELECT l.*, c.name as category_name 
                FROM links l 
                JOIN categories c ON l.category_id = c.id 
                WHERE l.title LIKE :q OR l.url LIKE :q OR l.description LIKE :q 
                ORDER BY l.clicks DESC 
                LIMIT 10
            ');
            $searchTerm = '%' . $q . '%';
            $stmt->bindValue(':q', $searchTerm, SQLITE3_TEXT);
            $result = $stmt->execute();
            
            $results = [];
            while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
                $results[] = $row;
            }
            
            jsonResponse(['success' => true, 'results' => $results]);
            break;
        
        case 'redirect_link':
            $id = (int)($_GET['id'] ?? 0);
            if (!$id) {
                header('Location: index.php');
                exit;
            }
            
            $db = getDb();
            $stmt = $db->prepare('SELECT url FROM links WHERE id = :id');
            $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
            $result = $stmt->execute();
            $link = $result->fetchArray(SQLITE3_ASSOC);
            
            if ($link) {
                incrementLinkClicks($id);
                header('Location: ' . $link['url']);
            } else {
                header('Location: index.php');
            }
            exit;
        
        case 'suggest_link':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                jsonResponse(['success' => false, 'message' => 'Метод не разрешён'], 405);
            }
            
            $csrfToken = $_POST['csrf_token'] ?? '';
            if (!validateCsrfToken($csrfToken)) {
                jsonResponse(['success' => false, 'message' => 'Неверный CSRF токен'], 403);
            }
            
            $allowSuggestions = getSetting('allow_suggestions', '1');
            if ($allowSuggestions !== '1') {
                jsonResponse(['success' => false, 'message' => 'Предложения отключены'], 403);
            }
            
            $url = sanitizeInput($_POST['url'] ?? '');
            if (!isValidUrl($url)) {
                jsonResponse(['success' => false, 'message' => 'Неверный URL'], 400);
            }
            
            $db = getDb();
            $stmt = $db->prepare('INSERT INTO suggested_links (url, ip_address, user_agent, status) VALUES (:url, :ip, :ua, "pending")');
            $stmt->bindValue(':url', $url, SQLITE3_TEXT);
            $stmt->bindValue(':ip', getUserIp(), SQLITE3_TEXT);
            $stmt->bindValue(':ua', $_SERVER['HTTP_USER_AGENT'] ?? '', SQLITE3_TEXT);
            $stmt->execute();
            
            logAction('suggest_link', ['url' => $url]);
            
            jsonResponse(['success' => true, 'message' => 'Ссылка отправлена на модерацию']);
            break;
        
        // ==================== ЗАЩИЩЁННЫЕ ДЕЙСТВИЯ ====================
        
        case 'login':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                jsonResponse(['success' => false, 'message' => 'Метод не разрешён'], 405);
            }
            
            $csrfToken = $_POST['csrf_token'] ?? '';
            if (!validateCsrfToken($csrfToken)) {
                jsonResponse(['success' => false, 'message' => 'Неверный CSRF токен'], 403);
            }
            
            $password = $_POST['password'] ?? '';
            $storedHash = getSetting('admin_password');
            
            if ($storedHash && verifyPassword($password, $storedHash)) {
                regenerateSessionId();
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_user_id'] = 1;
                
                logAction('admin_login', [], 1);
                jsonResponse(['success' => true]);
            } else {
                logAction('admin_login_failed', ['password_attempt' => substr($password, 0, 2) . '***']);
                jsonResponse(['success' => false, 'message' => 'Неверный пароль'], 401);
            }
            break;
        
        case 'logout':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                jsonResponse(['success' => false, 'message' => 'Метод не разрешён'], 405);
            }
            
            session_destroy();
            jsonResponse(['success' => true]);
            break;
        
        case 'add_news':
        case 'update_news':
        case 'delete_news':
        case 'add_link':
        case 'update_link':
        case 'delete_link':
        case 'add_category':
        case 'update_category':
        case 'delete_category':
        case 'reorder_categories':
        case 'approve_suggestion':
        case 'reject_suggestion':
        case 'update_settings':
        case 'change_password':
        case 'export_data':
        case 'import_data':
        case 'create_backup':
        case 'clear_links':
            requireAdmin();
            
            $csrfToken = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? '';
            if (!validateCsrfToken($csrfToken)) {
                jsonResponse(['success' => false, 'message' => 'Неверный CSRF токен'], 403);
            }
            
            handleProtectedAction($action);
            break;
        
        default:
            jsonResponse(['success' => false, 'message' => 'Действие не найдено'], 404);
    }
} catch (Exception $e) {
    error_log("API Error: " . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Внутренняя ошибка сервера'], 500);
}

/**
 * Обработка защищённых действий
 */
function handleProtectedAction(string $action): void {
    $db = getDb();
    
    switch ($action) {
        case 'add_news':
            $title = sanitizeInput($_POST['title'] ?? '');
            $excerpt = $_POST['excerpt'] ?? '';
            $content = $_POST['content'] ?? '';
            $imageUrl = sanitizeInput($_POST['image_url'] ?? '');
            $author = sanitizeInput($_POST['author'] ?? 'Администратор');
            $status = $_POST['status'] ?? 'draft';
            
            if (!$title) {
                jsonResponse(['success' => false, 'message' => 'Заголовок обязателен'], 400);
            }
            
            $stmt = $db->prepare('INSERT INTO news (title, excerpt, content, image_url, author, status, created_at, updated_at) VALUES (:title, :excerpt, :content, :image_url, :author, :status, datetime("now"), datetime("now"))');
            $stmt->bindValue(':title', $title, SQLITE3_TEXT);
            $stmt->bindValue(':excerpt', $excerpt, SQLITE3_TEXT);
            $stmt->bindValue(':content', $content, SQLITE3_TEXT);
            $stmt->bindValue(':image_url', $imageUrl, SQLITE3_TEXT);
            $stmt->bindValue(':author', $author, SQLITE3_TEXT);
            $stmt->bindValue(':status', $status, SQLITE3_TEXT);
            $stmt->execute();
            
            logAction('add_news', ['title' => $title], $_SESSION['admin_user_id']);
            jsonResponse(['success' => true]);
            break;
        
        case 'update_news':
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) {
                jsonResponse(['success' => false, 'message' => 'ID обязателен'], 400);
            }
            
            $title = sanitizeInput($_POST['title'] ?? '');
            $excerpt = $_POST['excerpt'] ?? '';
            $content = $_POST['content'] ?? '';
            $imageUrl = sanitizeInput($_POST['image_url'] ?? '');
            $author = sanitizeInput($_POST['author'] ?? 'Администратор');
            $status = $_POST['status'] ?? 'draft';
            
            if (!$title) {
                jsonResponse(['success' => false, 'message' => 'Заголовок обязателен'], 400);
            }
            
            $stmt = $db->prepare('UPDATE news SET title = :title, excerpt = :excerpt, content = :content, image_url = :image_url, author = :author, status = :status, updated_at = datetime("now") WHERE id = :id');
            $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
            $stmt->bindValue(':title', $title, SQLITE3_TEXT);
            $stmt->bindValue(':excerpt', $excerpt, SQLITE3_TEXT);
            $stmt->bindValue(':content', $content, SQLITE3_TEXT);
            $stmt->bindValue(':image_url', $imageUrl, SQLITE3_TEXT);
            $stmt->bindValue(':author', $author, SQLITE3_TEXT);
            $stmt->bindValue(':status', $status, SQLITE3_TEXT);
            $stmt->execute();
            
            logAction('update_news', ['id' => $id, 'title' => $title], $_SESSION['admin_user_id']);
            jsonResponse(['success' => true]);
            break;
        
        case 'delete_news':
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) {
                jsonResponse(['success' => false, 'message' => 'ID обязателен'], 400);
            }
            
            $stmt = $db->prepare('DELETE FROM news WHERE id = :id');
            $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
            $stmt->execute();
            
            logAction('delete_news', ['id' => $id], $_SESSION['admin_user_id']);
            jsonResponse(['success' => true]);
            break;
        
        case 'add_link':
            $categoryId = (int)($_POST['category_id'] ?? 0);
            $title = sanitizeInput($_POST['title'] ?? '');
            $url = sanitizeInput($_POST['url'] ?? '');
            $description = $_POST['description'] ?? '';
            $additionalInfo = $_POST['additional_info'] ?? '';
            
            if (!$categoryId || !$title || !$url) {
                jsonResponse(['success' => false, 'message' => 'Все обязательные поля должны быть заполнены'], 400);
            }
            
            if (!isValidUrl($url)) {
                jsonResponse(['success' => false, 'message' => 'Неверный URL'], 400);
            }
            
            if (isDuplicateUrl($url)) {
                jsonResponse(['success' => false, 'message' => 'Такой URL уже существует'], 400);
            }
            
            $favicon = getFavicon($url);
            
            $stmt = $db->prepare('INSERT INTO links (category_id, title, url, description, additional_info, favicon, created_at) VALUES (:category_id, :title, :url, :description, :additional_info, :favicon, datetime("now"))');
            $stmt->bindValue(':category_id', $categoryId, SQLITE3_INTEGER);
            $stmt->bindValue(':title', $title, SQLITE3_TEXT);
            $stmt->bindValue(':url', $url, SQLITE3_TEXT);
            $stmt->bindValue(':description', $description, SQLITE3_TEXT);
            $stmt->bindValue(':additional_info', $additionalInfo, SQLITE3_TEXT);
            $stmt->bindValue(':favicon', $favicon, SQLITE3_TEXT);
            $stmt->execute();
            
            logAction('add_link', ['title' => $title, 'url' => $url], $_SESSION['admin_user_id']);
            jsonResponse(['success' => true]);
            break;
        
        case 'update_link':
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) {
                jsonResponse(['success' => false, 'message' => 'ID обязателен'], 400);
            }
            
            $categoryId = (int)($_POST['category_id'] ?? 0);
            $title = sanitizeInput($_POST['title'] ?? '');
            $url = sanitizeInput($_POST['url'] ?? '');
            $description = $_POST['description'] ?? '';
            $additionalInfo = $_POST['additional_info'] ?? '';
            
            if (!$categoryId || !$title || !$url) {
                jsonResponse(['success' => false, 'message' => 'Все обязательные поля должны быть заполнены'], 400);
            }
            
            if (!isValidUrl($url)) {
                jsonResponse(['success' => false, 'message' => 'Неверный URL'], 400);
            }
            
            if (isDuplicateUrl($url, $id)) {
                jsonResponse(['success' => false, 'message' => 'Такой URL уже существует'], 400);
            }
            
            $favicon = getFavicon($url);
            
            $stmt = $db->prepare('UPDATE links SET category_id = :category_id, title = :title, url = :url, description = :description, additional_info = :additional_info, favicon = :favicon WHERE id = :id');
            $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
            $stmt->bindValue(':category_id', $categoryId, SQLITE3_INTEGER);
            $stmt->bindValue(':title', $title, SQLITE3_TEXT);
            $stmt->bindValue(':url', $url, SQLITE3_TEXT);
            $stmt->bindValue(':description', $description, SQLITE3_TEXT);
            $stmt->bindValue(':additional_info', $additionalInfo, SQLITE3_TEXT);
            $stmt->bindValue(':favicon', $favicon, SQLITE3_TEXT);
            $stmt->execute();
            
            logAction('update_link', ['id' => $id, 'title' => $title], $_SESSION['admin_user_id']);
            jsonResponse(['success' => true]);
            break;
        
        case 'delete_link':
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) {
                jsonResponse(['success' => false, 'message' => 'ID обязателен'], 400);
            }
            
            $stmt = $db->prepare('DELETE FROM links WHERE id = :id');
            $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
            $stmt->execute();
            
            logAction('delete_link', ['id' => $id], $_SESSION['admin_user_id']);
            jsonResponse(['success' => true]);
            break;
        
        case 'add_category':
            $name = sanitizeInput($_POST['name'] ?? '');
            $description = $_POST['description'] ?? '';
            $color = sanitizeInput($_POST['color'] ?? '#3b82f6');
            $icon = sanitizeInput($_POST['icon'] ?? 'fas fa-link');
            $sortOrder = (int)($_POST['sort_order'] ?? 0);
            
            if (!$name) {
                jsonResponse(['success' => false, 'message' => 'Название обязательно'], 400);
            }
            
            $stmt = $db->prepare('INSERT INTO categories (name, description, color, icon, sort_order, created_at) VALUES (:name, :description, :color, :icon, :sort_order, datetime("now"))');
            $stmt->bindValue(':name', $name, SQLITE3_TEXT);
            $stmt->bindValue(':description', $description, SQLITE3_TEXT);
            $stmt->bindValue(':color', $color, SQLITE3_TEXT);
            $stmt->bindValue(':icon', $icon, SQLITE3_TEXT);
            $stmt->bindValue(':sort_order', $sortOrder, SQLITE3_INTEGER);
            $stmt->execute();
            
            logAction('add_category', ['name' => $name], $_SESSION['admin_user_id']);
            jsonResponse(['success' => true]);
            break;
        
        case 'update_category':
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) {
                jsonResponse(['success' => false, 'message' => 'ID обязателен'], 400);
            }
            
            $name = sanitizeInput($_POST['name'] ?? '');
            $description = $_POST['description'] ?? '';
            $color = sanitizeInput($_POST['color'] ?? '#3b82f6');
            $icon = sanitizeInput($_POST['icon'] ?? 'fas fa-link');
            $sortOrder = (int)($_POST['sort_order'] ?? 0);
            
            if (!$name) {
                jsonResponse(['success' => false, 'message' => 'Название обязательно'], 400);
            }
            
            $stmt = $db->prepare('UPDATE categories SET name = :name, description = :description, color = :color, icon = :icon, sort_order = :sort_order WHERE id = :id');
            $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
            $stmt->bindValue(':name', $name, SQLITE3_TEXT);
            $stmt->bindValue(':description', $description, SQLITE3_TEXT);
            $stmt->bindValue(':color', $color, SQLITE3_TEXT);
            $stmt->bindValue(':icon', $icon, SQLITE3_TEXT);
            $stmt->bindValue(':sort_order', $sortOrder, SQLITE3_INTEGER);
            $stmt->execute();
            
            logAction('update_category', ['id' => $id, 'name' => $name], $_SESSION['admin_user_id']);
            jsonResponse(['success' => true]);
            break;
        
        case 'delete_category':
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) {
                jsonResponse(['success' => false, 'message' => 'ID обязателен'], 400);
            }
            
            $stmt = $db->prepare('DELETE FROM categories WHERE id = :id');
            $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
            $stmt->execute();
            
            logAction('delete_category', ['id' => $id], $_SESSION['admin_user_id']);
            jsonResponse(['success' => true]);
            break;
        
        case 'approve_suggestion':
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) {
                jsonResponse(['success' => false, 'message' => 'ID обязателен'], 400);
            }
            
            // Просто удаляем предложение (админ сам добавит ссылку через модалку)
            $stmt = $db->prepare('DELETE FROM suggested_links WHERE id = :id');
            $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
            $stmt->execute();
            
            logAction('approve_suggestion', ['id' => $id], $_SESSION['admin_user_id']);
            jsonResponse(['success' => true]);
            break;
        
        case 'reject_suggestion':
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) {
                jsonResponse(['success' => false, 'message' => 'ID обязателен'], 400);
            }
            
            $stmt = $db->prepare('DELETE FROM suggested_links WHERE id = :id');
            $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
            $stmt->execute();
            
            logAction('reject_suggestion', ['id' => $id], $_SESSION['admin_user_id']);
            jsonResponse(['success' => true]);
            break;
        
        case 'update_settings':
            $settings = [
                'site_name' => sanitizeInput($_POST['site_name'] ?? ''),
                'site_description' => $_POST['site_description'] ?? '',
                'site_icon' => sanitizeInput($_POST['site_icon'] ?? ''),
                'allow_suggestions' => isset($_POST['allow_suggestions']) ? '1' : '0',
            ];
            
            foreach ($settings as $key => $value) {
                updateSetting($key, $value);
            }
            
            logAction('update_settings', $settings, $_SESSION['admin_user_id']);
            jsonResponse(['success' => true]);
            break;
        
        case 'change_password':
            $newPassword = $_POST['new_password'] ?? '';
            if (strlen($newPassword) < 6) {
                jsonResponse(['success' => false, 'message' => 'Пароль должен быть не менее 6 символов'], 400);
            }
            
            $hashedPassword = hashPassword($newPassword);
            updateSetting('admin_password', $hashedPassword);
            
            logAction('change_password', [], $_SESSION['admin_user_id']);
            jsonResponse(['success' => true]);
            break;
        
        case 'export_data':
            $type = $_GET['type'] ?? $_POST['type'] ?? 'all';
            $data = exportData($type);
            
            header('Content-Type: application/json; charset=utf-8');
            header('Content-Disposition: attachment; filename="export_' . $type . '_' . date('Y-m-d') . '.json"');
            echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            exit;
            break;
        
        case 'import_data':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['import_file'])) {
                jsonResponse(['success' => false, 'message' => 'Файл не загружен'], 400);
            }
            
            $file = $_FILES['import_file'];
            $content = file_get_contents($file['tmp_name']);
            $data = json_decode($content, true);
            
            if (!$data) {
                jsonResponse(['success' => false, 'message' => 'Неверный формат JSON'], 400);
            }
            
            $skipExisting = isset($_POST['skip_existing']) && $_POST['skip_existing'] === '1';
            $stats = importData($data, $skipExisting);
            
            jsonResponse(['success' => true, 'message' => 'Импорт завершён', 'stats' => $stats]);
            break;
        
        case 'create_backup':
            $backupFile = createBackup();
            
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . basename($backupFile) . '"');
            readfile($backupFile);
            exit;
            break;
        
        case 'clear_links':
            clearAllLinks();
            jsonResponse(['success' => true]);
            break;
    }
}
