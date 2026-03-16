<?php
/**
 * Мастер установки News + Links System
 * Создаёт базу данных, таблицы и заполняет демо-данными
 */

require_once 'functions.php';

// Проверка, не установлена ли уже система
if (isDatabaseInstalled()) {
    die('Система уже установлена. Удалите database.db для повторной установки.');
}

// Создание директорий
$dirsCreated = true;
if (!is_dir(LOGS_DIR)) {
    $dirsCreated = $dirsCreated && mkdir(LOGS_DIR, 0755, true);
}
if (!is_dir(BACKUP_DIR)) {
    $dirsCreated = $dirsCreated && mkdir(BACKUP_DIR, 0755, true);
}

if (!$dirsCreated) {
    die('Ошибка: не удалось создать директории. Проверьте права на запись.');
}

try {
    $db = getDb();
    
    // Создание таблиц
    $db->exec('
        CREATE TABLE IF NOT EXISTS settings (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            key TEXT UNIQUE NOT NULL,
            value TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )
    ');
    
    $db->exec('
        CREATE TABLE IF NOT EXISTS categories (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            description TEXT,
            color TEXT DEFAULT "#3b82f6",
            icon TEXT DEFAULT "fas fa-link",
            sort_order INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )
    ');
    
    $db->exec('
        CREATE TABLE IF NOT EXISTS links (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            category_id INTEGER NOT NULL,
            title TEXT NOT NULL,
            url TEXT NOT NULL,
            description TEXT,
            additional_info TEXT,
            favicon TEXT,
            clicks INTEGER DEFAULT 0,
            sort_order INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
        )
    ');
    
    $db->exec('
        CREATE TABLE IF NOT EXISTS suggested_links (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            url TEXT NOT NULL,
            ip_address TEXT,
            user_agent TEXT,
            status TEXT DEFAULT "pending",
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )
    ');
    
    $db->exec('
        CREATE TABLE IF NOT EXISTS news (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            excerpt TEXT,
            content TEXT NOT NULL,
            image_url TEXT,
            author TEXT DEFAULT "Администратор",
            status TEXT DEFAULT "draft",
            views INTEGER DEFAULT 0,
            sort_order INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )
    ');
    
    $db->exec('
        CREATE TABLE IF NOT EXISTS logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            action TEXT NOT NULL,
            data TEXT,
            ip_address TEXT,
            user_id INTEGER,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )
    ');
    
    // Создание индексов
    $db->exec('CREATE INDEX IF NOT EXISTS idx_links_category ON links(category_id)');
    $db->exec('CREATE INDEX IF NOT EXISTS idx_news_status ON news(status)');
    $db->exec('CREATE INDEX IF NOT EXISTS idx_news_created ON news(created_at DESC)');
    $db->exec('CREATE INDEX IF NOT EXISTS idx_suggested_status ON suggested_links(status)');
    
    // Заполнение настроек по умолчанию
    $defaultPassword = hashPassword('admin123');
    
    $db->exec("INSERT INTO settings (key, value) VALUES ('site_name', 'News Portal')");
    $db->exec("INSERT INTO settings (key, value) VALUES ('site_description', 'Новостной портал с каталогом полезных ссылок')");
    $db->exec("INSERT INTO settings (key, value) VALUES ('site_icon', 'fas fa-newspaper')");
    $db->exec("INSERT INTO settings (key, value) VALUES ('allow_suggestions', '1')");
    $db->exec("INSERT INTO settings (key, value) VALUES ('admin_password', '$defaultPassword')");
    
    // Демо-категории
    $db->exec("INSERT INTO categories (name, description, color, icon, sort_order) VALUES 
        ('Разработка', 'Ресурсы для разработчиков', '#3b82f6', 'fas fa-code', 1),
        ('Дизайн', 'Инструменты для дизайнеров', '#ec4899', 'fas fa-palette', 2),
        ('Маркетинг', 'Сервисы для маркетинга', '#10b981', 'fas fa-bullhorn', 3),
        ('Образование', 'Онлайн-курсы и обучение', '#f59e0b', 'fas fa-graduation-cap', 4),
        ('Новости IT', 'Технологические новости', '#8b5cf6', 'fas fa-rss', 5)
    ");
    
    // Демо-ссылки
    $db->exec("INSERT INTO links (category_id, title, url, description, favicon) VALUES 
        (1, 'GitHub', 'https://github.com', 'Хостинг для IT-проектов', 'https://www.google.com/s2/favicons?domain=github.com&sz=64'),
        (1, 'Stack Overflow', 'https://stackoverflow.com', 'Вопросы и ответы для программистов', 'https://www.google.com/s2/favicons?domain=stackoverflow.com&sz=64'),
        (1, 'MDN Web Docs', 'https://developer.mozilla.org', 'Документация для веб-разработчиков', 'https://www.google.com/s2/favicons?domain=developer.mozilla.org&sz=64'),
        (2, 'Figma', 'https://figma.com', 'Онлайн-редактор для дизайна интерфейсов', 'https://www.google.com/s2/favicons?domain=figma.com&sz=64'),
        (2, 'Dribbble', 'https://dribbble.com', 'Портфолио дизайнеров', 'https://www.google.com/s2/favicons?domain=dribbble.com&sz=64'),
        (2, 'Behance', 'https://behance.net', 'Платформа для творческих профессионалов', 'https://www.google.com/s2/favicons?domain=behance.net&sz=64'),
        (3, 'Google Analytics', 'https://analytics.google.com', 'Веб-аналитика', 'https://www.google.com/s2/favicons?domain=analytics.google.com&sz=64'),
        (3, 'Mailchimp', 'https://mailchimp.com', 'Email-маркетинг', 'https://www.google.com/s2/favicons?domain=mailchimp.com&sz=64'),
        (4, 'Coursera', 'https://coursera.org', 'Онлайн-курсы от университетов', 'https://www.google.com/s2/favicons?domain=coursera.org&sz=64'),
        (4, 'Udemy', 'https://udemy.com', 'Платформа онлайн-обучения', 'https://www.google.com/s2/favicons?domain=udemy.com&sz=64'),
        (5, 'Habr', 'https://habr.com', 'Сообщество IT-специалистов', 'https://www.google.com/s2/favicons?domain=habr.com&sz=64'),
        (5, 'TechCrunch', 'https://techcrunch.com', 'Новости технологий', 'https://www.google.com/s2/favicons?domain=techcrunch.com&sz=64')
    ");
    
    // Демо-новости
    $db->exec("INSERT INTO news (title, excerpt, content, image_url, author, status, views) VALUES 
        ('Запуск нового портала', 'Мы рады представить вам наш новый новостной портал с каталогом полезных ссылок.', '<h1>Добро пожаловать!</h1><p>Мы рады представить вам наш новый портал, который объединяет в себе новости и каталог полезных ресурсов.</p><h2>Что вас ждёт?</h2><ul><li>Актуальные новости из мира IT</li><li>Каталог проверенных ресурсов</li><li>Удобный поиск и фильтрация</li></ul><blockquote>Мы постоянно работаем над улучшением функционала!</blockquote>', 'https://picsum.photos/seed/news1/800/400', 'Администратор', 'published', 150),
        ('Обновление системы v2.0', 'Вышло крупное обновление системы с новыми возможностями.', '<h1>Новые возможности</h1><p>В версии 2.0 мы добавили:</p><ul><li>Тёмную тему</li><li>Улучшенный поиск</li><li>Фильтрацию по категориям</li><li>Мобильную адаптацию</li></ul><h2>Как обновиться?</h2><p>Просто замените файлы на сервере.</p>', 'https://picsum.photos/seed/news2/800/400', 'Администратор', 'published', 89),
        ('Советы по безопасности', 'Основные правила безопасности при работе в интернете.', '<h1>Безопасность прежде всего</h1><p>Несколько важных советов:</p><ol><li>Используйте сложные пароли</li><li>Включайте двухфакторную аутентификацию</li><li>Не переходите по подозрительным ссылкам</li></ol><pre><code>// Пример безопасного пароля\nconst password = \"Str0ng_P@ssw0rd!\";</code></pre>', 'https://picsum.photos/seed/news3/800/400', 'Администратор', 'published', 67),
        ('Тренды веб-разработки 2024', 'Какие технологии будут популярны в этом году.', '<h1>Главные тренды</h1><p>В 2024 году стоит обратить внимание на:</p><ul><li>Искусственный интеллект</li><li>WebAssembly</li><li>Прогрессивные веб-приложения</li><li>Микросервисную архитектуру</li></ul>', 'https://picsum.photos/seed/news4/800/400', 'Администратор', 'published', 234),
        ('Черновик будущей новости', 'Эта новость ещё не опубликована.', '<p>Содержимое черновика...</p>', '', 'Администратор', 'draft', 0)
    ");
    
    // Логирование установки
    $db->exec("INSERT INTO logs (action, data, ip_address) VALUES ('install', '{\"version\": \"6.0\"}', '" . getUserIp() . "')");
    
    echo '<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Установка завершена</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center">
    <div class="bg-white p-8 rounded-xl shadow-lg max-w-md w-full text-center">
        <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
            <i class="fas fa-check text-3xl text-green-500"></i>
        </div>
        <h1 class="text-2xl font-bold mb-4">Установка завершена!</h1>
        <p class="text-gray-600 mb-6">
            База данных создана, таблицы настроены, демо-данные загружены.
        </p>
        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6 text-left">
            <p class="font-medium text-yellow-800 mb-2"><i class="fas fa-exclamation-triangle mr-2"></i>Важно!</p>
            <ul class="text-sm text-yellow-700 space-y-1">
                <li>• Пароль администратора: <strong>admin123</strong></li>
                <li>• Обязательно удалите файл <strong>install.php</strong></li>
                <li>• Смените пароль в настройках админ-панели</li>
            </ul>
        </div>
        <div class="space-y-3">
            <a href="index.php" class="block w-full py-3 bg-primary hover:bg-blue-600 text-white rounded-lg font-medium transition-colors">
                Перейти на сайт
            </a>
            <a href="admin.php" class="block w-full py-3 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg font-medium transition-colors">
                Войти в админ-панель
            </a>
        </div>
    </div>
</body>
</html>';

} catch (Exception $e) {
    die('Ошибка установки: ' . $e->getMessage());
}
