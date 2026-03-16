<?php
/**
 * Основные функции для News + Links System
 * Работа с БД, валидация, безопасность, логирование
 */

// Константы путей
define('DB_PATH', __DIR__ . '/database.db');
define('LOGS_DIR', __DIR__ . '/logs');
define('BACKUP_DIR', __DIR__ . '/backups');

/**
 * Подключение к базе данных SQLite
 */
function getDb(): SQLite3 {
    static $db = null;
    if ($db === null) {
        $db = new SQLite3(DB_PATH);
        $db->enableExceptions(true);
        // Включаем поддержку внешних ключей
        $db->exec('PRAGMA foreign_keys = ON');
    }
    return $db;
}

/**
 * Инициализация сессии с безопасными настройками
 */
function initSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_only_cookies', 1);
        ini_set('session.cookie_samesite', 'Strict');
        session_start();
    }
}

/**
 * Регенерация ID сессии для безопасности
 */
function regenerateSessionId(): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
}

/**
 * Генерация CSRF токена
 */
function generateCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Проверка CSRF токена
 */
function validateCsrfToken(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Хеширование пароля
 */
function hashPassword(string $password): string {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Проверка пароля
 */
function verifyPassword(string $password, string $hash): bool {
    return password_verify($password, $hash);
}

/**
 * Получение IP адреса пользователя
 */
function getUserIp(): string {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
    }
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

/**
 * Логирование действий
 */
function logAction(string $action, array $data = [], int $userId = null): void {
    try {
        $db = getDb();
        $stmt = $db->prepare('INSERT INTO logs (action, data, ip_address, user_id, created_at) VALUES (:action, :data, :ip, :user_id, datetime("now"))');
        $stmt->bindValue(':action', $action, SQLITE3_TEXT);
        $stmt->bindValue(':data', json_encode($data), SQLITE3_TEXT);
        $stmt->bindValue(':ip', getUserIp(), SQLITE3_TEXT);
        $stmt->bindValue(':user_id', $userId, SQLITE3_INTEGER);
        $stmt->execute();
        $stmt->close();
        
        // Также логируем в файл
        $logFile = LOGS_DIR . '/actions_' . date('Y-m-d') . '.log';
        $logEntry = sprintf(
            "[%s] %s | IP: %s | User: %d | Data: %s\n",
            date('Y-m-d H:i:s'),
            $action,
            getUserIp(),
            $userId ?? 0,
            json_encode($data)
        );
        file_put_contents($logFile, $logEntry, FILE_APPEND);
    } catch (Exception $e) {
        error_log("Logging error: " . $e->getMessage());
    }
}

/**
 * Проверка авторизации администратора
 */
function isAdminLoggedIn(): bool {
    initSession();
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

/**
 * Требует авторизации администратора
 */
function requireAdmin(): void {
    if (!isAdminLoggedIn()) {
        header('Location: admin.php');
        exit;
    }
}

/**
 * Безопасный вывод HTML
 */
function e(string $string): string {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Валидация URL
 */
function isValidUrl(string $url): bool {
    return filter_var($url, FILTER_VALIDATE_URL) !== false;
}

/**
 * Получение фавиконки через Google Favicon Service
 */
function getFavicon(string $url): string {
    $domain = parse_url($url, PHP_URL_HOST);
    if ($domain) {
        return 'https://www.google.com/s2/favicons?domain=' . urlencode($domain) . '&sz=64';
    }
    return '';
}

/**
 * Получение настройки из БД
 */
function getSetting(string $key, $default = '') {
    try {
        $db = getDb();
        $stmt = $db->prepare('SELECT value FROM settings WHERE key = :key');
        $stmt->bindValue(':key', $key, SQLITE3_TEXT);
        $result = $stmt->execute();
        if ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            return $row['value'];
        }
        return $default;
    } catch (Exception $e) {
        return $default;
    }
}

/**
 * Обновление настройки
 */
function updateSetting(string $key, string $value): void {
    try {
        $db = getDb();
        $stmt = $db->prepare('INSERT OR REPLACE INTO settings (key, value) VALUES (:key, :value)');
        $stmt->bindValue(':key', $key, SQLITE3_TEXT);
        $stmt->bindValue(':value', $value, SQLITE3_TEXT);
        $stmt->execute();
        $stmt->close();
    } catch (Exception $e) {
        error_log("Settings update error: " . $e->getMessage());
    }
}

/**
 * Получение всех настроек
 */
function getAllSettings(): array {
    try {
        $db = getDb();
        $result = $db->query('SELECT key, value FROM settings');
        $settings = [];
        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $settings[$row['key']] = $row['value'];
        }
        return $settings;
    } catch (Exception $e) {
        return [];
    }
}

/**
 * Пагинация
 */
function getPagination(int $total, int $perPage, int $currentPage): array {
    $totalPages = ceil($total / $perPage);
    $currentPage = max(1, min($currentPage, $totalPages));
    $offset = ($currentPage - 1) * $perPage;
    
    return [
        'total' => $total,
        'per_page' => $perPage,
        'current_page' => $currentPage,
        'total_pages' => $totalPages,
        'offset' => $offset,
        'has_prev' => $currentPage > 1,
        'has_next' => $currentPage < $totalPages,
    ];
}

/**
 * Форматирование даты
 */
function formatDate(string $date, string $format = 'd.m.Y H:i'): string {
    $timestamp = strtotime($date);
    return date($format, $timestamp);
}

/**
 * Форматирование относительной даты ("5 минут назад")
 */
function timeAgo(string $datetime): string {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    
    if ($diff < 60) {
        return 'только что';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        return "$mins мин. назад";
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return "$hours ч. назад";
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return "$days дн. назад";
    } else {
        return formatDate($datetime, 'd.m.Y');
    }
}

/**
 * Подсчёт времени чтения текста
 */
function getReadingTime(string $content): int {
    $words = str_word_count(strip_tags($content));
    return max(1, ceil($words / 200)); // Средняя скорость 200 слов/мин
}

/**
 * Извлечение заголовков для оглавления
 */
function extractHeadings(string $content): array {
    $headings = [];
    preg_match_all('/<h([1-3])[^>]*>(.*?)<\/h\1>/is', $content, $matches, PREG_SET_ORDER);
    foreach ($matches as $match) {
        $id = 'heading-' . count($headings);
        $headings[] = [
            'level' => (int)$match[1],
            'content' => $match[2],
            'id' => $id,
        ];
    }
    return $headings;
}

/**
 * Добавление ID к заголовкам в контенте
 */
function addHeadingIds(string $content): string {
    $counter = 0;
    return preg_replace_callback('/<h([1-3])([^>]*)>(.*?)<\/h\1>/is', function($matches) use (&$counter) {
        $id = 'heading-' . $counter++;
        return "<h{$matches[1]} id=\"$id\"{$matches[2]}>{$matches[3]}</h{$matches[1]}>";
    }, $content);
}

/**
 * JSON ответ
 */
function jsonResponse(array $data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Проверка существования таблиц БД
 */
function isDatabaseInstalled(): bool {
    try {
        $db = getDb();
        $result = $db->querySingle("SELECT name FROM sqlite_master WHERE type='table' AND name='settings'");
        return $result !== null;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Создание резервной копии БД
 */
function createBackup(): string {
    $backupFile = BACKUP_DIR . '/backup_' . date('Y-m-d_H-i-s') . '.db';
    copy(DB_PATH, $backupFile);
    return $backupFile;
}

/**
 * Очистка таблицы links
 */
function clearAllLinks(): void {
    try {
        $db = getDb();
        $db->exec('DELETE FROM links');
        $db->exec('DELETE FROM suggested_links');
        logAction('clear_links', [], $_SESSION['admin_user_id'] ?? null);
    } catch (Exception $e) {
        error_log("Clear links error: " . $e->getMessage());
    }
}

/**
 * Экспорт данных в JSON
 */
function exportData(string $type = 'all'): array {
    $db = getDb();
    $data = [];
    
    if ($type === 'all' || $type === 'categories') {
        $result = $db->query('SELECT * FROM categories ORDER BY sort_order, id');
        $data['categories'] = [];
        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $data['categories'][] = $row;
        }
    }
    
    if ($type === 'all' || $type === 'links') {
        $result = $db->query('SELECT * FROM links ORDER BY id');
        $data['links'] = [];
        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $data['links'][] = $row;
        }
    }
    
    if ($type === 'all' || $type === 'news') {
        $result = $db->query('SELECT * FROM news ORDER BY id');
        $data['news'] = [];
        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $data['news'][] = $row;
        }
    }
    
    return $data;
}

/**
 * Импорт данных из JSON
 */
function importData(array $data, bool $skipExisting = true): array {
    $db = getDb();
    $stats = ['categories' => 0, 'links' => 0, 'news' => 0, 'errors' => 0];
    
    try {
        $db->exec('BEGIN TRANSACTION');
        
        // Импорт категорий
        if (!empty($data['categories'])) {
            $stmt = $db->prepare('INSERT OR IGNORE INTO categories (id, name, description, color, icon, sort_order, created_at) VALUES (:id, :name, :description, :color, :icon, :sort_order, :created_at)');
            foreach ($data['categories'] as $cat) {
                try {
                    $stmt->bindValue(':id', $cat['id'], SQLITE3_INTEGER);
                    $stmt->bindValue(':name', $cat['name'], SQLITE3_TEXT);
                    $stmt->bindValue(':description', $cat['description'] ?? '', SQLITE3_TEXT);
                    $stmt->bindValue(':color', $cat['color'] ?? '#3b82f6', SQLITE3_TEXT);
                    $stmt->bindValue(':icon', $cat['icon'] ?? 'fas fa-link', SQLITE3_TEXT);
                    $stmt->bindValue(':sort_order', $cat['sort_order'] ?? 0, SQLITE3_INTEGER);
                    $stmt->bindValue(':created_at', $cat['created_at'] ?? date('Y-m-d H:i:s'), SQLITE3_TEXT);
                    $stmt->execute();
                    $stats['categories']++;
                } catch (Exception $e) {
                    $stats['errors']++;
                }
            }
        }
        
        // Импорт ссылок
        if (!empty($data['links'])) {
            $stmt = $db->prepare('INSERT OR IGNORE INTO links (id, category_id, title, url, description, additional_info, favicon, clicks, sort_order, created_at) VALUES (:id, :category_id, :title, :url, :description, :additional_info, :favicon, :clicks, :sort_order, :created_at)');
            foreach ($data['links'] as $link) {
                try {
                    $stmt->bindValue(':id', $link['id'], SQLITE3_INTEGER);
                    $stmt->bindValue(':category_id', $link['category_id'], SQLITE3_INTEGER);
                    $stmt->bindValue(':title', $link['title'], SQLITE3_TEXT);
                    $stmt->bindValue(':url', $link['url'], SQLITE3_TEXT);
                    $stmt->bindValue(':description', $link['description'] ?? '', SQLITE3_TEXT);
                    $stmt->bindValue(':additional_info', $link['additional_info'] ?? '', SQLITE3_TEXT);
                    $stmt->bindValue(':favicon', $link['favicon'] ?? '', SQLITE3_TEXT);
                    $stmt->bindValue(':clicks', $link['clicks'] ?? 0, SQLITE3_INTEGER);
                    $stmt->bindValue(':sort_order', $link['sort_order'] ?? 0, SQLITE3_INTEGER);
                    $stmt->bindValue(':created_at', $link['created_at'] ?? date('Y-m-d H:i:s'), SQLITE3_TEXT);
                    $stmt->execute();
                    $stats['links']++;
                } catch (Exception $e) {
                    $stats['errors']++;
                }
            }
        }
        
        // Импорт новостей
        if (!empty($data['news'])) {
            $stmt = $db->prepare('INSERT OR IGNORE INTO news (id, title, excerpt, content, image_url, author, status, views, sort_order, created_at, updated_at) VALUES (:id, :title, :excerpt, :content, :image_url, :author, :status, :views, :sort_order, :created_at, :updated_at)');
            foreach ($data['news'] as $news) {
                try {
                    $stmt->bindValue(':id', $news['id'], SQLITE3_INTEGER);
                    $stmt->bindValue(':title', $news['title'], SQLITE3_TEXT);
                    $stmt->bindValue(':excerpt', $news['excerpt'] ?? '', SQLITE3_TEXT);
                    $stmt->bindValue(':content', $news['content'], SQLITE3_TEXT);
                    $stmt->bindValue(':image_url', $news['image_url'] ?? '', SQLITE3_TEXT);
                    $stmt->bindValue(':author', $news['author'] ?? 'Администратор', SQLITE3_TEXT);
                    $stmt->bindValue(':status', $news['status'] ?? 'published', SQLITE3_TEXT);
                    $stmt->bindValue(':views', $news['views'] ?? 0, SQLITE3_INTEGER);
                    $stmt->bindValue(':sort_order', $news['sort_order'] ?? 0, SQLITE3_INTEGER);
                    $stmt->bindValue(':created_at', $news['created_at'] ?? date('Y-m-d H:i:s'), SQLITE3_TEXT);
                    $stmt->bindValue(':updated_at', $news['updated_at'] ?? date('Y-m-d H:i:s'), SQLITE3_TEXT);
                    $stmt->execute();
                    $stats['news']++;
                } catch (Exception $e) {
                    $stats['errors']++;
                }
            }
        }
        
        $db->exec('COMMIT');
        logAction('import_data', $stats, $_SESSION['admin_user_id'] ?? null);
    } catch (Exception $e) {
        $db->exec('ROLLBACK');
        $stats['errors']++;
        error_log("Import error: " . $e->getMessage());
    }
    
    return $stats;
}

/**
 * Увеличение счётчика просмотров новости
 */
function incrementNewsViews(int $newsId): void {
    try {
        $db = getDb();
        $stmt = $db->prepare('UPDATE news SET views = views + 1 WHERE id = :id');
        $stmt->bindValue(':id', $newsId, SQLITE3_INTEGER);
        $stmt->execute();
        $stmt->close();
    } catch (Exception $e) {
        error_log("Increment views error: " . $e->getMessage());
    }
}

/**
 * Увеличение счётчика кликов ссылки
 */
function incrementLinkClicks(int $linkId): void {
    try {
        $db = getDb();
        $stmt = $db->prepare('UPDATE links SET clicks = clicks + 1 WHERE id = :id');
        $stmt->bindValue(':id', $linkId, SQLITE3_INTEGER);
        $stmt->execute();
        $stmt->close();
    } catch (Exception $e) {
        error_log("Increment clicks error: " . $e->getMessage());
    }
}

/**
 * Проверка на дубликат URL
 */
function isDuplicateUrl(string $url, int $excludeId = null): bool {
    try {
        $db = getDb();
        $sql = 'SELECT COUNT(*) FROM links WHERE url = :url';
        if ($excludeId !== null) {
            $sql .= ' AND id != :exclude_id';
        }
        $stmt = $db->prepare($sql);
        $stmt->bindValue(':url', $url, SQLITE3_TEXT);
        if ($excludeId !== null) {
            $stmt->bindValue(':exclude_id', $excludeId, SQLITE3_INTEGER);
        }
        $result = $stmt->execute();
        $row = $result->fetchArray(SQLITE3_NUM);
        return $row[0] > 0;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Обрезка текста до определённой длины
 */
function truncateText(string $text, int $length = 100): string {
    if (mb_strlen($text) <= $length) {
        return $text;
    }
    return mb_substr($text, 0, $length) . '...';
}

/**
 * Генерация случайного цвета
 */
function generateRandomColor(): string {
    $colors = ['#3b82f6', '#ef4444', '#10b981', '#f59e0b', '#8b5cf6', '#ec4899', '#06b6d4', '#84cc16'];
    return $colors[array_rand($colors)];
}

/**
 * Валидация email
 */
function isValidEmail(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Санитизация входных данных
 */
function sanitizeInput(string $input): string {
    return trim(strip_tags($input));
}

/**
 * Проверка прав доступа к действию API
 */
function checkApiAccess(string $action): bool {
    $protectedActions = [
        'add_news', 'update_news', 'delete_news',
        'add_link', 'update_link', 'delete_link',
        'add_category', 'update_category', 'delete_category', 'reorder_categories',
        'approve_suggestion', 'reject_suggestion',
        'update_settings', 'change_password',
        'export_data', 'import_data', 'create_backup', 'clear_links',
    ];
    
    if (in_array($action, $protectedActions)) {
        return isAdminLoggedIn();
    }
    
    return true;
}
