<?php
/**
 * Шаблоны HTML для News + Links System
 * Класс Templates содержит все методы для генерации HTML
 */

class Templates {
    
    /**
     * Базовая структура HTML документа
     */
    public static function baseLayout(string $title, string $content, array $extraData = []): string {
        $siteName = e(getSetting('site_name', 'News Portal'));
        $siteDescription = e(getSetting('site_description', 'Новостной портал с каталогом ссылок'));
        $siteIcon = e(getSetting('site_icon', 'fas fa-newspaper'));
        $allowSuggestions = getSetting('allow_suggestions', '1');
        $csrfToken = generateCsrfToken();
        
        ob_start();
        ?>
<!DOCTYPE html>
<html lang="ru" class="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?> - <?= $siteName ?></title>
    <meta name="description" content="<?= $siteDescription ?>">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: '#3b82f6',
                        secondary: '#64748b',
                    }
                }
            }
        }
    </script>
    <style>
        .prose h1, .prose h2, .prose h3 { color: inherit; }
        .prose pre { background: #1e293b; color: #f1f5f9; padding: 1rem; border-radius: 0.5rem; overflow-x: auto; }
        .prose code { background: #e2e8f0; color: #dc2626; padding: 0.125rem 0.25rem; border-radius: 0.25rem; font-size: 0.875em; }
        .dark .prose code { background: #374151; color: #fca5a5; }
        .prose blockquote { border-left: 4px solid #3b82f6; padding-left: 1rem; font-style: italic; }
        .scroll-progress { position: fixed; top: 0; left: 0; height: 3px; background: linear-gradient(to right, #3b82f6, #8b5cf6); z-index: 100; transition: width 0.1s; }
        .fade-in { animation: fadeIn 0.3s ease-in; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
    </style>
</head>
<body class="bg-gray-50 dark:bg-gray-900 text-gray-900 dark:text-gray-100 transition-colors duration-200">
    <div class="scroll-progress" id="scrollProgress"></div>
    
    <!-- Header -->
    <header class="bg-white dark:bg-gray-800 shadow-sm sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <a href="index.php" class="flex items-center space-x-2">
                    <i class="<?= $siteIcon ?> text-2xl text-primary"></i>
                    <span class="text-xl font-bold"><?= $siteName ?></span>
                </a>
                
                <nav class="hidden md:flex space-x-6">
                    <a href="index.php" class="hover:text-primary transition-colors">Главная</a>
                    <a href="index.php#news" class="hover:text-primary transition-colors">Новости</a>
                    <a href="index.php#links" class="hover:text-primary transition-colors">Каталог</a>
                </nav>
                
                <div class="flex items-center space-x-4">
                    <?php if ($allowSuggestions === '1'): ?>
                    <button onclick="openSuggestModal()" class="text-sm bg-primary hover:bg-blue-600 text-white px-4 py-2 rounded-lg transition-colors">
                        <i class="fas fa-plus mr-1"></i> Предложить
                    </button>
                    <?php endif; ?>
                    
                    <button onclick="toggleTheme()" class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors" title="Сменить тему">
                        <i class="fas fa-moon dark:hidden"></i>
                        <i class="fas fa-sun hidden dark:inline"></i>
                    </button>
                    
                    <a href="admin.php" class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors" title="Админ-панель">
                        <i class="fas fa-cog"></i>
                    </a>
                </div>
            </div>
        </div>
    </header>
    
    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <?= $content ?>
    </main>
    
    <!-- Footer -->
    <footer class="bg-white dark:bg-gray-800 border-t dark:border-gray-700 mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <div class="text-center text-gray-500 dark:text-gray-400">
                <p>&copy; <?= date('Y') ?> <?= $siteName ?>. Все права защищены.</p>
            </div>
        </div>
    </footer>
    
    <!-- Search Modal -->
    <div id="searchModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden" onclick="closeSearchModal(event)">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white dark:bg-gray-800 rounded-lg w-full max-w-2xl" onclick="event.stopPropagation()">
                <div class="p-4 border-b dark:border-gray-700">
                    <div class="relative">
                        <input type="text" id="searchInput" placeholder="Поиск по ссылкам..." 
                               class="w-full pl-10 pr-4 py-3 bg-gray-100 dark:bg-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary"
                               oninput="searchLinks(this.value)">
                        <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        <button onclick="closeSearchModal()" class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-gray-600">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
                <div id="searchResults" class="max-h-96 overflow-y-auto"></div>
            </div>
        </div>
    </div>
    
    <!-- Suggest Modal -->
    <div id="suggestModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white dark:bg-gray-800 rounded-lg w-full max-w-md" onclick="event.stopPropagation()">
                <div class="p-6">
                    <h3 class="text-xl font-bold mb-4">Предложить ссылку</h3>
                    <form id="suggestForm" onsubmit="submitSuggestion(event)">
                        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                        <div class="mb-4">
                            <label class="block text-sm font-medium mb-2">URL ссылки *</label>
                            <input type="url" name="url" required class="w-full px-3 py-2 bg-gray-100 dark:bg-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary">
                        </div>
                        <div class="flex justify-end space-x-2">
                            <button type="button" onclick="closeSuggestModal()" class="px-4 py-2 text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg">Отмена</button>
                            <button type="submit" class="px-4 py-2 bg-primary hover:bg-blue-600 text-white rounded-lg">Отправить</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Toast Notification -->
    <div id="toast" class="fixed bottom-4 right-4 bg-gray-800 dark:bg-gray-200 text-white dark:text-gray-800 px-6 py-3 rounded-lg shadow-lg transform translate-y-20 opacity-0 transition-all duration-300 z-50"></div>
    
    <script>
        // Theme management
        function initTheme() {
            const saved = localStorage.getItem('theme');
            if (saved === 'dark' || (!saved && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            }
        }
        
        function toggleTheme() {
            document.documentElement.classList.toggle('dark');
            localStorage.setItem('theme', document.documentElement.classList.contains('dark') ? 'dark' : 'light');
        }
        
        // Search
        function openSearchModal() {
            document.getElementById('searchModal').classList.remove('hidden');
            setTimeout(() => document.getElementById('searchInput').focus(), 100);
        }
        
        function closeSearchModal(e) {
            if (!e || e.target.id === 'searchModal') {
                document.getElementById('searchModal').classList.add('hidden');
            }
        }
        
        async function searchLinks(query) {
            if (query.length < 2) {
                document.getElementById('searchResults').innerHTML = '';
                return;
            }
            
            try {
                const response = await fetch('api.php?action=search&q=' + encodeURIComponent(query));
                const data = await response.json();
                renderSearchResults(data.results || []);
            } catch (e) {
                console.error('Search error:', e);
            }
        }
        
        function renderSearchResults(results) {
            const container = document.getElementById('searchResults');
            if (results.length === 0) {
                container.innerHTML = '<div class="p-4 text-center text-gray-500">Ничего не найдено</div>';
                return;
            }
            
            container.innerHTML = results.map(r => `
                <a href="${e(r.url)}" target="_blank" class="block p-4 hover:bg-gray-50 dark:hover:bg-gray-700 border-b dark:border-gray-700 last:border-0">
                    <div class="flex items-start space-x-3">
                        <img src="${e(r.favicon)}" alt="" class="w-8 h-8 rounded" onerror="this.src='data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 24 24%22 fill=%22gray%22><rect width=%2224%22 height=%2224%22 rx=%224%22/></svg>'">
                        <div class="flex-1 min-w-0">
                            <div class="font-medium truncate">${e(r.title)}</div>
                            <div class="text-sm text-gray-500 truncate">${e(r.description || r.url)}</div>
                            <div class="text-xs text-primary mt-1">${e(r.category_name)}</div>
                        </div>
                    </div>
                </a>
            `).join('');
        }
        
        // Suggest modal
        function openSuggestModal() {
            document.getElementById('suggestModal').classList.remove('hidden');
        }
        
        function closeSuggestModal() {
            document.getElementById('suggestModal').classList.add('hidden');
            document.getElementById('suggestForm').reset();
        }
        
        async function submitSuggestion(e) {
            e.preventDefault();
            const form = e.target;
            const formData = new FormData(form);
            
            try {
                const response = await fetch('api.php?action=suggest_link', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();
                
                if (data.success) {
                    showToast('Ссылка отправлена на модерацию!');
                    closeSuggestModal();
                } else {
                    showToast(data.message || 'Ошибка отправки', true);
                }
            } catch (err) {
                showToast('Ошибка соединения', true);
            }
        }
        
        // Toast notifications
        function showToast(message, isError = false) {
            const toast = document.getElementById('toast');
            toast.textContent = message;
            toast.className = `fixed bottom-4 right-4 px-6 py-3 rounded-lg shadow-lg transform transition-all duration-300 z-50 ${isError ? 'bg-red-600 text-white' : 'bg-green-600 text-white'}`;
            toast.style.transform = 'translateY(0)';
            toast.style.opacity = '1';
            
            setTimeout(() => {
                toast.style.transform = 'translateY(100%)';
                toast.style.opacity = '0';
            }, 3000);
        }
        
        // Scroll progress
        function updateScrollProgress() {
            const winScroll = document.body.scrollTop || document.documentElement.scrollTop;
            const height = document.documentElement.scrollHeight - document.documentElement.clientHeight;
            const scrolled = (winScroll / height) * 100;
            document.getElementById('scrollProgress').style.width = scrolled + '%';
        }
        
        // Back to top button
        function createBackToTop() {
            const btn = document.createElement('button');
            btn.id = 'backToTop';
            btn.innerHTML = '<i class="fas fa-arrow-up"></i>';
            btn.className = 'fixed bottom-4 left-4 bg-primary hover:bg-blue-600 text-white w-12 h-12 rounded-full shadow-lg opacity-0 pointer-events-none transition-all duration-300 z-40';
            btn.onclick = () => window.scrollTo({top: 0, behavior: 'smooth'});
            document.body.appendChild(btn);
            
            window.addEventListener('scroll', () => {
                if (window.scrollY > 300) {
                    btn.classList.remove('opacity-0', 'pointer-events-none');
                } else {
                    btn.classList.add('opacity-0', 'pointer-events-none');
                }
            });
        }
        
        // Initialize
        document.addEventListener('DOMContentLoaded', () => {
            initTheme();
            createBackToTop();
            window.addEventListener('scroll', updateScrollProgress);
            
            // Keyboard shortcuts
            document.addEventListener('keydown', (e) => {
                if (e.key === '/' && !['INPUT', 'TEXTAREA'].includes(document.activeElement.tagName)) {
                    e.preventDefault();
                    openSearchModal();
                }
                if (e.key === 'Escape') {
                    closeSearchModal();
                    closeSuggestModal();
                }
            });
        });
        
        // Escape helper
        function e(str) {
            const div = document.createElement('div');
            div.textContent = str;
            return div.innerHTML;
        }
    </script>
</body>
</html>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Главная страница
     */
    public static function homePage(array $news, array $pagination, array $categoriesWithLinks): string {
        $content = self::newsSection($news, $pagination) . self::linksCatalog($categoriesWithLinks);
        return self::baseLayout('Главная', $content);
    }
    
    /**
     * Секция новостей
     */
    public static function newsSection(array $news, array $pagination): string {
        ob_start();
        ?>
<section id="news" class="mb-16">
    <div class="flex items-center justify-between mb-8">
        <h2 class="text-3xl font-bold"><i class="fas fa-newspaper text-primary mr-3"></i>Последние новости</h2>
    </div>
    
    <?php if (empty($news)): ?>
    <div class="text-center py-12 text-gray-500">
        <i class="fas fa-newspaper text-6xl mb-4 opacity-30"></i>
        <p>Новостей пока нет</p>
    </div>
    <?php else: ?>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php foreach ($news as $item): ?>
        <article class="bg-white dark:bg-gray-800 rounded-xl shadow-sm hover:shadow-md transition-shadow overflow-hidden">
            <?php if ($item['image_url']): ?>
            <a href="news.php?id=<?= $item['id'] ?>" class="block">
                <img src="<?= e($item['image_url']) ?>" alt="<?= e($item['title']) ?>" class="w-full h-48 object-cover hover:scale-105 transition-transform duration-300">
            </a>
            <?php endif; ?>
            <div class="p-5">
                <div class="flex items-center text-sm text-gray-500 dark:text-gray-400 mb-3 space-x-4">
                    <span><i class="fas fa-user mr-1"></i><?= e($item['author']) ?></span>
                    <span><i class="fas fa-calendar mr-1"></i><?= formatDate($item['created_at'], 'd.m.Y') ?></span>
                    <span><i class="fas fa-eye mr-1"></i><?= (int)$item['views'] ?></span>
                </div>
                <h3 class="text-xl font-bold mb-2 hover:text-primary transition-colors">
                    <a href="news.php?id=<?= $item['id'] ?>"><?= e($item['title']) ?></a>
                </h3>
                <p class="text-gray-600 dark:text-gray-400 mb-4 line-clamp-3"><?= e(truncateText(strip_tags($item['excerpt']), 150)) ?></p>
                <a href="news.php?id=<?= $item['id'] ?>" class="inline-flex items-center text-primary hover:text-blue-600 font-medium">
                    Читать далее <i class="fas fa-arrow-right ml-2"></i>
                </a>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
    
    <!-- Pagination -->
    <?php if ($pagination['total_pages'] > 1): ?>
    <div class="mt-8 flex justify-center">
        <nav class="flex space-x-2">
            <?php if ($pagination['has_prev']): ?>
            <a href="?page=<?= $pagination['current_page'] - 1 ?>#news" class="px-4 py-2 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                <i class="fas fa-chevron-left"></i>
            </a>
            <?php endif; ?>
            
            <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
            <a href="?page=<?= $i ?>#news" class="px-4 py-2 rounded-lg transition-colors <?= $i === $pagination['current_page'] ? 'bg-primary text-white' : 'bg-white dark:bg-gray-800 hover:bg-gray-100 dark:hover:bg-gray-700' ?>">
                <?= $i ?>
            </a>
            <?php endfor; ?>
            
            <?php if ($pagination['has_next']): ?>
            <a href="?page=<?= $pagination['current_page'] + 1 ?>#news" class="px-4 py-2 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                <i class="fas fa-chevron-right"></i>
            </a>
            <?php endif; ?>
        </nav>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</section>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Каталог ссылок
     */
    public static function linksCatalog(array $categoriesWithLinks): string {
        $csrfToken = generateCsrfToken();
        ob_start();
        ?>
<section id="links" class="mb-16">
    <div class="flex items-center justify-between mb-8">
        <h2 class="text-3xl font-bold"><i class="fas fa-link text-primary mr-3"></i>Каталог ссылок</h2>
        <button onclick="openSearchModal()" class="px-4 py-2 bg-gray-100 dark:bg-gray-700 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
            <i class="fas fa-search mr-2"></i>Поиск
        </button>
    </div>
    
    <!-- Category Filter -->
    <div class="flex flex-wrap gap-2 mb-8" id="categoryFilter">
        <button data-category="all" class="category-btn active px-4 py-2 bg-primary text-white rounded-full text-sm font-medium transition-colors">
            Все категории
        </button>
        <?php foreach ($categoriesWithLinks as $cat): ?>
        <button data-category="<?= $cat['id'] ?>" class="category-btn px-4 py-2 bg-white dark:bg-gray-800 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-full text-sm font-medium transition-colors" style="border-left: 3px solid <?= e($cat['color']) ?>">
            <i class="<?= e($cat['icon']) ?> mr-2"></i><?= e($cat['name']) ?>
        </button>
        <?php endforeach; ?>
    </div>
    
    <!-- Categories -->
    <?php foreach ($categoriesWithLinks as $cat): ?>
    <div class="category-section mb-10" data-category-id="<?= $cat['id'] ?>">
        <div class="flex items-center mb-4">
            <div class="w-1 h-8 rounded mr-3" style="background: <?= e($cat['color']) ?>"></div>
            <h3 class="text-2xl font-bold"><?= e($cat['name']) ?></h3>
            <span class="ml-3 text-sm text-gray-500 dark:text-gray-400">(<?= count($cat['links']) ?>)</span>
        </div>
        
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            <?php 
            $visibleLinks = array_slice($cat['links'], 0, 12);
            $hiddenLinks = array_slice($cat['links'], 12);
            foreach ($visibleLinks as $link): 
            ?>
            <a href="api.php?action=redirect_link&id=<?= $link['id'] ?>" target="_blank" 
               class="link-card bg-white dark:bg-gray-800 rounded-lg p-4 hover:shadow-md transition-all group border-l-4" 
               style="border-left-color: <?= e($cat['color']) ?>"
               data-category="<?= $cat['id'] ?>">
                <div class="flex items-start space-x-3">
                    <img src="<?= e($link['favicon']) ?>" alt="" class="w-10 h-10 rounded flex-shrink-0" 
                         onerror="this.src='data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 24 24%22 fill=%22gray%22><rect width=%2224%22 height=%2224%22 rx=%224%22/></svg>'">
                    <div class="flex-1 min-w-0">
                        <h4 class="font-medium truncate group-hover:text-primary transition-colors"><?= e($link['title']) ?></h4>
                        <?php if ($link['description']): ?>
                        <p class="text-sm text-gray-500 dark:text-gray-400 truncate mt-1"><?= e($link['description']) ?></p>
                        <?php endif; ?>
                        <?php if ($link['additional_info']): ?>
                        <p class="text-xs text-gray-400 dark:text-gray-500 mt-2"><?= e($link['additional_info']) ?></p>
                        <?php endif; ?>
                        <div class="flex items-center mt-2 text-xs text-gray-400">
                            <i class="fas fa-click mr-1"></i><?= (int)$link['clicks'] ?>
                        </div>
                    </div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
        
        <?php if (!empty($hiddenLinks)): ?>
        <div class="hidden-links mt-4 hidden">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                <?php foreach ($hiddenLinks as $link): ?>
                <a href="api.php?action=redirect_link&id=<?= $link['id'] ?>" target="_blank" 
                   class="link-card bg-white dark:bg-gray-800 rounded-lg p-4 hover:shadow-md transition-all group border-l-4" 
                   style="border-left-color: <?= e($cat['color']) ?>"
                   data-category="<?= $cat['id'] ?>">
                    <div class="flex items-start space-x-3">
                        <img src="<?= e($link['favicon']) ?>" alt="" class="w-10 h-10 rounded flex-shrink-0" 
                             onerror="this.src='data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 24 24%22 fill=%22gray%22><rect width=%2224%22 height=%2224%22 rx=%224%22/></svg>'">
                        <div class="flex-1 min-w-0">
                            <h4 class="font-medium truncate group-hover:text-primary transition-colors"><?= e($link['title']) ?></h4>
                            <?php if ($link['description']): ?>
                            <p class="text-sm text-gray-500 dark:text-gray-400 truncate mt-1"><?= e($link['description']) ?></p>
                            <?php endif; ?>
                            <?php if ($link['additional_info']): ?>
                            <p class="text-xs text-gray-400 dark:text-gray-500 mt-2"><?= e($link['additional_info']) ?></p>
                            <?php endif; ?>
                            <div class="flex items-center mt-2 text-xs text-gray-400">
                                <i class="fas fa-click mr-1"></i><?= (int)$link['clicks'] ?>
                            </div>
                        </div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        <button class="show-more-btn mt-4 w-full py-2 bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 rounded-lg transition-colors" onclick="toggleMoreLinks(this)">
            Показать ещё <i class="fas fa-chevron-down ml-2"></i>
        </button>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</section>

<script>
// Category filter
document.querySelectorAll('.category-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.category-btn').forEach(b => {
            b.classList.remove('active', 'bg-primary', 'text-white');
            b.classList.add('bg-white', 'dark:bg-gray-800');
        });
        this.classList.remove('bg-white', 'dark:bg-gray-800');
        this.classList.add('active', 'bg-primary', 'text-white');
        
        const catId = this.dataset.category;
        document.querySelectorAll('.category-section').forEach(section => {
            if (catId === 'all' || section.dataset.categoryId === catId) {
                section.classList.remove('hidden');
            } else {
                section.classList.add('hidden');
            }
        });
    });
});

// Toggle more links
function toggleMoreLinks(btn) {
    const hiddenLinks = btn.previousElementSibling;
    const isHidden = hiddenLinks.classList.contains('hidden');
    hiddenLinks.classList.toggle('hidden');
    btn.innerHTML = isHidden ? 'Свернуть <i class="fas fa-chevron-up ml-2"></i>' : 'Показать ещё <i class="fas fa-chevron-down ml-2"></i>';
}
</script>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Страница новости
     */
    public static function newsPage(array $news, array $prevNews, array $nextNews, array $popularNews, array $relatedNews): string {
        $content = addHeadingIds($news['content']);
        $headings = extractHeadings($content);
        $readingTime = getReadingTime($content);
        $siteName = e(getSetting('site_name', 'News Portal'));
        
        // JSON-LD Schema
        $jsonLd = [
            '@context' => 'https://schema.org',
            '@type' => 'NewsArticle',
            'headline' => $news['title'],
            'description' => strip_tags($news['excerpt']),
            'image' => $news['image_url'],
            'datePublished' => $news['created_at'],
            'dateModified' => $news['updated_at'],
            'author' => ['@type' => 'Person', 'name' => $news['author']],
            'publisher' => ['@type' => 'Organization', 'name' => $siteName, 'logo' => ['@type' => 'ImageObject', 'url' => getSetting('site_icon')]],
        ];
        
        ob_start();
        ?>
<script type="application/ld+json"><?= json_encode($jsonLd, JSON_UNESCAPED_UNICODE) ?></script>

<div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
    <!-- Main Content -->
    <div class="lg:col-span-3">
        <article class="bg-white dark:bg-gray-800 rounded-xl shadow-sm overflow-hidden">
            <?php if ($news['image_url']): ?>
            <img src="<?= e($news['image_url']) ?>" alt="<?= e($news['title']) ?>" class="w-full h-64 md:h-96 object-cover">
            <?php endif; ?>
            
            <div class="p-6 md:p-8">
                <!-- Meta -->
                <div class="flex flex-wrap items-center gap-4 text-sm text-gray-500 dark:text-gray-400 mb-6">
                    <span><i class="fas fa-user mr-1"></i><?= e($news['author']) ?></span>
                    <span><i class="fas fa-calendar mr-1"></i><?= formatDate($news['created_at'], 'd.m.Y H:i') ?></span>
                    <span><i class="fas fa-eye mr-1"></i><?= (int)$news['views'] ?></span>
                    <span><i class="fas fa-clock mr-1"></i><?= $readingTime ?> мин. чтения</span>
                </div>
                
                <!-- Title -->
                <h1 class="text-3xl md:text-4xl font-bold mb-6"><?= e($news['title']) ?></h1>
                
                <!-- Excerpt -->
                <?php if ($news['excerpt']): ?>
                <div class="text-xl text-gray-600 dark:text-gray-300 mb-6 pb-6 border-b dark:border-gray-700">
                    <?= nl2br(e($news['excerpt'])) ?>
                </div>
                <?php endif; ?>
                
                <!-- Table of Contents -->
                <?php if (!empty($headings)): ?>
                <div class="mb-8 p-4 bg-gray-50 dark:bg-gray-700 rounded-lg">
                    <h3 class="font-bold mb-3"><i class="fas fa-list mr-2"></i>Содержание</h3>
                    <nav class="space-y-2">
                        <?php foreach ($headings as $heading): ?>
                        <a href="#<?= $heading['id'] ?>" class="block text-sm hover:text-primary transition-colors" style="padding-left: <?= ($heading['level'] - 1) * 16 ?>px">
                            <?= $heading['content'] ?>
                        </a>
                        <?php endforeach; ?>
                    </nav>
                </div>
                <?php endif; ?>
                
                <!-- Content -->
                <div class="prose dark:prose-invert max-w-none mb-8">
                    <?= $content ?>
                </div>
                
                <!-- Share -->
                <div class="border-t dark:border-gray-700 pt-6">
                    <h3 class="font-bold mb-4">Поделиться</h3>
                    <div class="flex flex-wrap gap-2">
                        <a href="https://t.me/share/url?url=<?= urlencode($_SERVER['REQUEST_SCHEME'] . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']) ?>" target="_blank" 
                           class="px-4 py-2 bg-[#229ED9] text-white rounded-lg hover:opacity-90 transition-opacity">
                            <i class="fab fa-telegram mr-2"></i>Telegram
                        </a>
                        <a href="https://vk.com/share.php?url=<?= urlencode($_SERVER['REQUEST_SCHEME'] . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']) ?>" target="_blank" 
                           class="px-4 py-2 bg-[#0077FF] text-white rounded-lg hover:opacity-90 transition-opacity">
                            <i class="fab fa-vk mr-2"></i>VK
                        </a>
                        <a href="https://twitter.com/intent/tweet?url=<?= urlencode($_SERVER['REQUEST_SCHEME'] . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']) ?>&text=<?= urlencode($news['title']) ?>" target="_blank" 
                           class="px-4 py-2 bg-[#1DA1F2] text-white rounded-lg hover:opacity-90 transition-opacity">
                            <i class="fab fa-twitter mr-2"></i>Twitter
                        </a>
                        <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode($_SERVER['REQUEST_SCHEME'] . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']) ?>" target="_blank" 
                           class="px-4 py-2 bg-[#4267B2] text-white rounded-lg hover:opacity-90 transition-opacity">
                            <i class="fab fa-facebook mr-2"></i>Facebook
                        </a>
                        <button onclick="copyLink()" class="px-4 py-2 bg-gray-200 dark:bg-gray-700 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-600 transition-colors">
                            <i class="fas fa-link mr-2"></i>Копировать
                        </button>
                    </div>
                </div>
            </div>
        </article>
        
        <!-- Navigation -->
        <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-4">
            <?php if ($prevNews): ?>
            <a href="news.php?id=<?= $prevNews['id'] ?>" class="bg-white dark:bg-gray-800 rounded-lg p-4 hover:shadow-md transition-shadow">
                <div class="text-sm text-gray-500 mb-1"><i class="fas fa-arrow-left mr-2"></i>Предыдущая новость</div>
                <div class="font-medium truncate"><?= e($prevNews['title']) ?></div>
            </a>
            <?php endif; ?>
            
            <?php if ($nextNews): ?>
            <a href="news.php?id=<?= $nextNews['id'] ?>" class="bg-white dark:bg-gray-800 rounded-lg p-4 hover:shadow-md transition-shadow md:ml-auto md:text-right">
                <div class="text-sm text-gray-500 mb-1">Следующая новость <i class="fas fa-arrow-right ml-2"></i></div>
                <div class="font-medium truncate"><?= e($nextNews['title']) ?></div>
            </a>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Sidebar -->
    <aside class="lg:col-span-1 space-y-6">
        <!-- Popular News -->
        <?php if (!empty($popularNews)): ?>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
            <h3 class="font-bold text-lg mb-4"><i class="fas fa-fire text-orange-500 mr-2"></i>Популярное</h3>
            <div class="space-y-4">
                <?php foreach (array_slice($popularNews, 0, 5) as $item): ?>
                <a href="news.php?id=<?= $item['id'] ?>" class="block group">
                    <div class="flex items-start space-x-3">
                        <span class="text-2xl font-bold text-gray-200 dark:text-gray-700 group-hover:text-primary transition-colors">#<?= $loop->iteration ?? ++$i ?></span>
                        <div>
                            <div class="font-medium text-sm line-clamp-2 group-hover:text-primary transition-colors"><?= e($item['title']) ?></div>
                            <div class="text-xs text-gray-400 mt-1"><i class="fas fa-eye mr-1"></i><?= (int)$item['views'] ?></div>
                        </div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Related News -->
        <?php if (!empty($relatedNews)): ?>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
            <h3 class="font-bold text-lg mb-4"><i class="fas fa-th-large text-primary mr-2"></i>Похожие новости</h3>
            <div class="space-y-4">
                <?php foreach (array_slice($relatedNews, 0, 5) as $item): ?>
                <a href="news.php?id=<?= $item['id'] ?>" class="block group">
                    <div class="font-medium text-sm line-clamp-2 group-hover:text-primary transition-colors"><?= e($item['title']) ?></div>
                    <div class="text-xs text-gray-400 mt-1"><?= formatDate($item['created_at'], 'd.m.Y') ?></div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </aside>
</div>

<script>
function copyLink() {
    navigator.clipboard.writeText(window.location.href).then(() => {
        showToast('Ссылка скопирована!');
    }).catch(() => {
        showToast('Не удалось скопировать', true);
    });
}
</script>
        <?php
        return self::baseLayout($news['title'], ob_get_clean());
    }
    
    /**
     * Админ-панель
     */
    public static function adminPanel(array $stats, array $news, array $links, array $categories, array $suggestions, array $settings): string {
        $csrfToken = generateCsrfToken();
        $isLoggedIn = isAdminLoggedIn();
        
        ob_start();
        ?>
<div class="min-h-screen bg-gray-100 dark:bg-gray-900">
    <!-- Admin Header -->
    <header class="bg-white dark:bg-gray-800 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <h1 class="text-2xl font-bold"><i class="fas fa-shield-alt text-primary mr-2"></i>Админ-панель</h1>
                <div class="flex items-center space-x-4">
                    <button onclick="toggleTheme()" class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700">
                        <i class="fas fa-moon dark:hidden"></i>
                        <i class="fas fa-sun hidden dark:inline"></i>
                    </button>
                    <?php if ($isLoggedIn): ?>
                    <a href="index.php" class="px-4 py-2 text-gray-600 dark:text-gray-400 hover:text-primary">На сайт</a>
                    <button onclick="logout()" class="px-4 py-2 bg-red-500 hover:bg-red-600 text-white rounded-lg">Выход</button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>
    
    <?php if (!$isLoggedIn): ?>
    <!-- Login Form -->
    <div class="max-w-md mx-auto mt-16 p-6 bg-white dark:bg-gray-800 rounded-xl shadow-sm">
        <h2 class="text-2xl font-bold mb-6 text-center">Вход в админ-панель</h2>
        <form id="loginForm" onsubmit="login(event)">
            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
            <div class="mb-4">
                <label class="block text-sm font-medium mb-2">Пароль</label>
                <input type="password" name="password" required class="w-full px-3 py-2 bg-gray-100 dark:bg-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary">
            </div>
            <button type="submit" class="w-full py-2 bg-primary hover:bg-blue-600 text-white rounded-lg font-medium">Войти</button>
        </form>
    </div>
    <?php else: ?>
    <!-- Dashboard -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Stats -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">Новости</div>
                        <div class="text-3xl font-bold"><?= $stats['news_count'] ?></div>
                    </div>
                    <i class="fas fa-newspaper text-4xl text-primary opacity-20"></i>
                </div>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">Категории</div>
                        <div class="text-3xl font-bold"><?= $stats['categories_count'] ?></div>
                    </div>
                    <i class="fas fa-folder text-4xl text-green-500 opacity-20"></i>
                </div>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">Ссылки</div>
                        <div class="text-3xl font-bold"><?= $stats['links_count'] ?></div>
                    </div>
                    <i class="fas fa-link text-4xl text-blue-500 opacity-20"></i>
                </div>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">Предложения</div>
                        <div class="text-3xl font-bold"><?= $stats['suggestions_count'] ?></div>
                    </div>
                    <i class="fas fa-lightbulb text-4xl text-yellow-500 opacity-20"></i>
                </div>
            </div>
        </div>
        
        <!-- Tabs -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm">
            <div class="border-b dark:border-gray-700">
                <nav class="flex space-x-8 px-6" aria-label="Tabs">
                    <button onclick="switchTab('news')" class="tab-btn py-4 px-1 border-b-2 border-primary font-medium text-primary">Новости</button>
                    <button onclick="switchTab('links')" class="tab-btn py-4 px-1 border-b-2 border-transparent font-medium text-gray-500 hover:text-gray-700 dark:hover:text-gray-300">Ссылки</button>
                    <button onclick="switchTab('categories')" class="tab-btn py-4 px-1 border-b-2 border-transparent font-medium text-gray-500 hover:text-gray-700 dark:hover:text-gray-300">Категории</button>
                    <button onclick="switchTab('suggestions')" class="tab-btn py-4 px-1 border-b-2 border-transparent font-medium text-gray-500 hover:text-gray-700 dark:hover:text-gray-300 relative">
                        Предложения
                        <?php if ($stats['suggestions_count'] > 0): ?>
                        <span class="absolute -top-1 -right-3 bg-red-500 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center"><?= $stats['suggestions_count'] ?></span>
                        <?php endif; ?>
                    </button>
                    <button onclick="switchTab('settings')" class="tab-btn py-4 px-1 border-b-2 border-transparent font-medium text-gray-500 hover:text-gray-700 dark:hover:text-gray-300">Настройки</button>
                </nav>
            </div>
            
            <!-- Tab Content -->
            <div class="p-6">
                <!-- News Tab -->
                <div id="newsTab" class="tab-content">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-xl font-bold">Управление новостями</h2>
                        <button onclick="openNewsModal()" class="px-4 py-2 bg-primary hover:bg-blue-600 text-white rounded-lg">
                            <i class="fas fa-plus mr-2"></i>Новая новость
                        </button>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="text-left text-sm text-gray-500 dark:text-gray-400 border-b dark:border-gray-700">
                                    <th class="pb-3 font-medium">Заголовок</th>
                                    <th class="pb-3 font-medium">Автор</th>
                                    <th class="pb-3 font-medium">Статус</th>
                                    <th class="pb-3 font-medium">Дата</th>
                                    <th class="pb-3 font-medium">Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($news as $item): ?>
                                <tr class="border-b dark:border-gray-700 last:border-0">
                                    <td class="py-3"><?= e($item['title']) ?></td>
                                    <td class="py-3 text-gray-500"><?= e($item['author']) ?></td>
                                    <td class="py-3">
                                        <span class="px-2 py-1 rounded-full text-xs <?= $item['status'] === 'published' ? 'bg-green-100 text-green-700 dark:bg-green-900 dark:text-green-300' : 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900 dark:text-yellow-300' ?>">
                                            <?= $item['status'] === 'published' ? 'Опубликовано' : 'Черновик' ?>
                                        </span>
                                    </td>
                                    <td class="py-3 text-gray-500"><?= formatDate($item['created_at'], 'd.m.Y') ?></td>
                                    <td class="py-3">
                                        <button onclick="editNews(<?= htmlspecialchars(json_encode($item)) ?>)" class="text-blue-500 hover:text-blue-600 mr-3"><i class="fas fa-edit"></i></button>
                                        <button onclick="deleteNews(<?= $item['id'] ?>)" class="text-red-500 hover:text-red-600"><i class="fas fa-trash"></i></button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Links Tab -->
                <div id="linksTab" class="tab-content hidden">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-xl font-bold">Управление ссылками</h2>
                        <button onclick="openLinkModal()" class="px-4 py-2 bg-primary hover:bg-blue-600 text-white rounded-lg">
                            <i class="fas fa-plus mr-2"></i>Добавить ссылку
                        </button>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="text-left text-sm text-gray-500 dark:text-gray-400 border-b dark:border-gray-700">
                                    <th class="pb-3 font-medium">Заголовок</th>
                                    <th class="pb-3 font-medium">URL</th>
                                    <th class="pb-3 font-medium">Категория</th>
                                    <th class="pb-3 font-medium">Клики</th>
                                    <th class="pb-3 font-medium">Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($links as $item): 
                                    $cat = current(array_filter($categories, fn($c) => $c['id'] == $item['category_id']));
                                ?>
                                <tr class="border-b dark:border-gray-700 last:border-0">
                                    <td class="py-3">
                                        <div class="flex items-center space-x-2">
                                            <img src="<?= e($item['favicon']) ?>" class="w-6 h-6 rounded">
                                            <span><?= e($item['title']) ?></span>
                                        </div>
                                    </td>
                                    <td class="py-3 text-sm text-gray-500 truncate max-w-xs"><?= e($item['url']) ?></td>
                                    <td class="py-3"><?= e($cat['name'] ?? '') ?></td>
                                    <td class="py-3"><?= (int)$item['clicks'] ?></td>
                                    <td class="py-3">
                                        <button onclick="editLink(<?= htmlspecialchars(json_encode($item)) ?>)" class="text-blue-500 hover:text-blue-600 mr-3"><i class="fas fa-edit"></i></button>
                                        <button onclick="deleteLink(<?= $item['id'] ?>)" class="text-red-500 hover:text-red-600"><i class="fas fa-trash"></i></button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Categories Tab -->
                <div id="categoriesTab" class="tab-content hidden">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-xl font-bold">Управление категориями</h2>
                        <button onclick="openCategoryModal()" class="px-4 py-2 bg-primary hover:bg-blue-600 text-white rounded-lg">
                            <i class="fas fa-plus mr-2"></i>Добавить категорию
                        </button>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="text-left text-sm text-gray-500 dark:text-gray-400 border-b dark:border-gray-700">
                                    <th class="pb-3 font-medium">Название</th>
                                    <th class="pb-3 font-medium">Описание</th>
                                    <th class="pb-3 font-medium">Цвет</th>
                                    <th class="pb-3 font-medium">Порядок</th>
                                    <th class="pb-3 font-medium">Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($categories as $item): ?>
                                <tr class="border-b dark:border-gray-700 last:border-0">
                                    <td class="py-3">
                                        <i class="<?= e($item['icon']) ?> mr-2" style="color: <?= e($item['color']) ?>"></i>
                                        <?= e($item['name']) ?>
                                    </td>
                                    <td class="py-3 text-gray-500"><?= e($item['description']) ?></td>
                                    <td class="py-3">
                                        <div class="w-6 h-6 rounded" style="background: <?= e($item['color']) ?>"></div>
                                    </td>
                                    <td class="py-3"><?= (int)$item['sort_order'] ?></td>
                                    <td class="py-3">
                                        <button onclick="editCategory(<?= htmlspecialchars(json_encode($item)) ?>)" class="text-blue-500 hover:text-blue-600 mr-3"><i class="fas fa-edit"></i></button>
                                        <button onclick="deleteCategory(<?= $item['id'] ?>)" class="text-red-500 hover:text-red-600"><i class="fas fa-trash"></i></button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Suggestions Tab -->
                <div id="suggestionsTab" class="tab-content hidden">
                    <h2 class="text-xl font-bold mb-6">Предложенные ссылки</h2>
                    <?php if (empty($suggestions)): ?>
                    <div class="text-center py-12 text-gray-500">Нет предложений</div>
                    <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($suggestions as $item): ?>
                        <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-4 flex items-center justify-between">
                            <div>
                                <div class="font-medium"><?= e($item['url']) ?></div>
                                <div class="text-sm text-gray-500"><?= formatDate($item['created_at']) ?> | IP: <?= e($item['ip_address']) ?></div>
                            </div>
                            <div class="flex space-x-2">
                                <button onclick="approveSuggestion(<?= $item['id'] ?>, '<?= e($item['url']) ?>')" class="px-3 py-1 bg-green-500 hover:bg-green-600 text-white rounded text-sm">Одобрить</button>
                                <button onclick="rejectSuggestion(<?= $item['id'] ?>)" class="px-3 py-1 bg-red-500 hover:bg-red-600 text-white rounded text-sm">Отклонить</button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Settings Tab -->
                <div id="settingsTab" class="tab-content hidden">
                    <h2 class="text-xl font-bold mb-6">Настройки сайта</h2>
                    <form id="settingsForm" onsubmit="saveSettings(event)" class="space-y-4 max-w-2xl">
                        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                        <div>
                            <label class="block text-sm font-medium mb-2">Название сайта</label>
                            <input type="text" name="site_name" value="<?= e($settings['site_name'] ?? '') ?>" class="w-full px-3 py-2 bg-gray-100 dark:bg-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-2">Описание</label>
                            <textarea name="site_description" rows="3" class="w-full px-3 py-2 bg-gray-100 dark:bg-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary"><?= e($settings['site_description'] ?? '') ?></textarea>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-2">Иконка (FontAwesome класс)</label>
                            <input type="text" name="site_icon" value="<?= e($settings['site_icon'] ?? 'fas fa-newspaper') ?>" class="w-full px-3 py-2 bg-gray-100 dark:bg-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary">
                        </div>
                        <div>
                            <label class="flex items-center">
                                <input type="checkbox" name="allow_suggestions" value="1" <?= ($settings['allow_suggestions'] ?? '1') === '1' ? 'checked' : '' ?> class="rounded">
                                <span class="ml-2 text-sm">Разрешить предложения ссылок</span>
                            </label>
                        </div>
                        <button type="submit" class="px-6 py-2 bg-primary hover:bg-blue-600 text-white rounded-lg">Сохранить</button>
                    </form>
                    
                    <hr class="my-8 dark:border-gray-700">
                    
                    <h3 class="text-lg font-bold mb-4">Смена пароля</h3>
                    <form onsubmit="changePassword(event)" class="space-y-4 max-w-md">
                        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                        <div>
                            <label class="block text-sm font-medium mb-2">Новый пароль</label>
                            <input type="password" name="new_password" required class="w-full px-3 py-2 bg-gray-100 dark:bg-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary">
                        </div>
                        <button type="submit" class="px-6 py-2 bg-gray-800 dark:bg-gray-600 hover:bg-gray-900 dark:hover:bg-gray-500 text-white rounded-lg">Сменить пароль</button>
                    </form>
                    
                    <hr class="my-8 dark:border-gray-700">
                    
                    <h3 class="text-lg font-bold mb-4">Экспорт / Импорт / Бэкап</h3>
                    <div class="flex flex-wrap gap-4">
                        <button onclick="exportData('all')" class="px-4 py-2 bg-green-500 hover:bg-green-600 text-white rounded-lg">
                            <i class="fas fa-download mr-2"></i>Экспорт всех данных
                        </button>
                        <button onclick="document.getElementById('importFile').click()" class="px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white rounded-lg">
                            <i class="fas fa-upload mr-2"></i>Импорт данных
                        </button>
                        <input type="file" id="importFile" accept=".json" class="hidden" onchange="importData(this)">
                        <button onclick="createBackup()" class="px-4 py-2 bg-purple-500 hover:bg-purple-600 text-white rounded-lg">
                            <i class="fas fa-database mr-2"></i>Создать бэкап БД
                        </button>
                        <button onclick="clearAllLinks()" class="px-4 py-2 bg-red-500 hover:bg-red-600 text-white rounded-lg">
                            <i class="fas fa-trash mr-2"></i>Очистить все ссылки
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Modals will be added via JavaScript -->

<script>
const csrfToken = '<?= $csrfToken ?>';

// Tab switching
function switchTab(tab) {
    document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('border-primary', 'text-primary');
        btn.classList.add('border-transparent', 'text-gray-500');
    });
    document.getElementById(tab + 'Tab').classList.remove('hidden');
    event.target.classList.remove('border-transparent', 'text-gray-500');
    event.target.classList.add('border-primary', 'text-primary');
}

// Login
async function login(e) {
    e.preventDefault();
    const formData = new FormData(e.target);
    
    try {
        const response = await fetch('api.php?action=login', { method: 'POST', body: formData });
        const data = await response.json();
        
        if (data.success) {
            location.reload();
        } else {
            showToast(data.message || 'Ошибка входа', true);
        }
    } catch (err) {
        showToast('Ошибка соединения', true);
    }
}

// Logout
async function logout() {
    try {
        await fetch('api.php?action=logout', { method: 'POST', body: new URLSearchParams({ csrf_token: csrfToken }) });
        location.reload();
    } catch (err) {
        location.reload();
    }
}

// Theme
function initTheme() {
    const saved = localStorage.getItem('theme');
    if (saved === 'dark' || (!saved && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
        document.documentElement.classList.add('dark');
    }
}
initTheme();

function toggleTheme() {
    document.documentElement.classList.toggle('dark');
    localStorage.setItem('theme', document.documentElement.classList.contains('dark') ? 'dark' : 'light');
}

// Toast
function showToast(message, isError = false) {
    const toast = document.createElement('div');
    toast.className = `fixed bottom-4 right-4 px-6 py-3 rounded-lg shadow-lg z-50 ${isError ? 'bg-red-600' : 'bg-green-600'} text-white`;
    toast.textContent = message;
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 3000);
}
</script>
        <?php
        return ob_get_clean();
    }
}
