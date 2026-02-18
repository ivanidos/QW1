<?php
// Main index page
include_once 'config.php';
include_once 'functions.php';

$categories = getCategories();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Link Catalog</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .dark-mode {
            background-color: #1f2937;
            color: white;
        }
        
        .dark-mode .card {
            background-color: #374151;
            color: white;
        }
        
        .dark-mode .category-header {
            background-color: #374151;
        }
        
        .light-mode {
            background-color: #ffffff;
            color: black;
        }
        
        .light-mode .card {
            background-color: #ffffff;
            color: black;
        }
        
        .light-mode .category-header {
            background-color: #e5e7eb;
        }
        
        .favicon-img {
            width: 16px;
            height: 16px;
            margin-right: 8px;
            vertical-align: middle;
        }
    </style>
</head>
<body class="light-mode transition-colors duration-300" id="mainBody">
    <!-- Header -->
    <header class="p-4 bg-gray-200 dark:bg-gray-700 flex justify-between items-center">
        <h1 class="text-xl font-bold">Link Catalog</h1>
        <div class="flex items-center space-x-4">
            <button id="themeToggle" class="bg-blue-500 hover:bg-blue-700 text-white py-2 px-4 rounded">
                <i class="fas fa-moon"></i> Toggle Theme
            </button>
            <a href="admin.php" class="bg-green-500 hover:bg-green-700 text-white py-2 px-4 rounded">
                <i class="fas fa-cog"></i> Admin Panel
            </a>
        </div>
    </header>

    <main class="container mx-auto p-4">
        <?php foreach ($categories as $category): ?>
            <div class="mb-8">
                <h2 class="text-2xl font-bold mb-4 category-header p-3 rounded-lg"><?php echo htmlspecialchars($category['name']); ?></h2>
                
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <?php 
                    $links = getCategoryLinks($category['id']);
                    foreach ($links as $link): ?>
                        <div class="card border rounded-lg p-4 shadow-md hover:shadow-lg transition-shadow">
                            <div class="flex items-center mb-2">
                                <img src="<?php echo htmlspecialchars($link['favicon_url']); ?>" alt="Favicon" class="favicon-img">
                                <h3 class="font-bold text-lg">
                                    <a href="<?php echo htmlspecialchars($link['url']); ?>" target="_blank" class="hover:underline">
                                        <?php echo htmlspecialchars($link['title']); ?>
                                    </a>
                                </h3>
                            </div>
                            <p class="text-sm mb-2"><?php echo htmlspecialchars($link['description']); ?></p>
                            <?php if (!empty($link['additional_info'])): ?>
                                <p class="text-xs text-gray-500 dark:text-gray-400"><?php echo htmlspecialchars($link['additional_info']); ?></p>
                            <?php endif; ?>
                            <div class="mt-3">
                                <a href="<?php echo htmlspecialchars($link['url']); ?>" target="_blank" class="text-blue-500 hover:text-blue-700 text-sm">
                                    <i class="fas fa-external-link-alt"></i> Continue to Link
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </main>

    <script>
        // Theme toggle functionality
        const themeToggle = document.getElementById('themeToggle');
        const body = document.getElementById('mainBody');
        const icon = themeToggle.querySelector('i');
        
        // Check for saved theme preference or respect OS preference
        const savedTheme = localStorage.getItem('theme');
        const prefersDarkScheme = window.matchMedia('(prefers-color-scheme: dark)');
        
        if (savedTheme === 'dark' || (!savedTheme && prefersDarkScheme.matches)) {
            body.classList.remove('light-mode');
            body.classList.add('dark-mode');
            icon.classList.remove('fa-moon');
            icon.classList.add('fa-sun');
        } else {
            body.classList.remove('dark-mode');
            body.classList.add('light-mode');
            icon.classList.remove('fa-sun');
            icon.classList.add('fa-moon');
        }
        
        themeToggle.addEventListener('click', () => {
            body.classList.toggle('light-mode');
            body.classList.toggle('dark-mode');
            
            if (body.classList.contains('dark-mode')) {
                localStorage.setItem('theme', 'dark');
                icon.classList.remove('fa-moon');
                icon.classList.add('fa-sun');
            } else {
                localStorage.setItem('theme', 'light');
                icon.classList.remove('fa-sun');
                icon.classList.add('fa-moon');
            }
        });
    </script>
</body>
</html>