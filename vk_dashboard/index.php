<?php
// VK Dashboard - Main Page
require_once 'config.php';

// Load plugins
$plugins = [];
$registered_plugins = [];

$pluginDir = PLUGIN_DIR;
if (is_dir($pluginDir)) {
    foreach (scandir($pluginDir) as $file) {
        if (pathinfo($file, PATHINFO_EXTENSION) === 'php') {
            include_once $pluginDir . '/' . $file;
            $pluginName = basename($file, '.php');
            $plugins[] = $pluginName;
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VK Dashboard - Social Network Utilities</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="bg-gray-100">
    <nav class="bg-indigo-700 text-white p-4 shadow-lg">
        <div class="container mx-auto flex justify-between items-center">
            <h1 class="text-xl font-bold flex items-center">
                <i class="fas fa-chart-bar mr-2"></i> VK Dashboard
            </h1>
            <div class="flex space-x-4">
                <button id="loginBtn" class="bg-white text-indigo-700 px-4 py-2 rounded-md font-medium hover:bg-gray-100 transition">Login</button>
                <button id="logoutBtn" class="hidden bg-red-500 text-white px-4 py-2 rounded-md font-medium hover:bg-red-600 transition">Logout</button>
            </div>
        </div>
    </nav>

    <div class="container mx-auto mt-6 px-4">
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
            <!-- Sidebar -->
            <div class="lg:col-span-1 bg-white p-6 rounded-lg shadow-md h-fit">
                <h2 class="text-lg font-semibold mb-4 text-gray-800">Dashboard Menu</h2>
                <ul class="space-y-2">
                    <li><a href="#" class="block py-2 px-4 bg-indigo-100 text-indigo-700 rounded-md"><i class="fas fa-home mr-2"></i> Home</a></li>
                    <li><a href="#" class="block py-2 px-4 hover:bg-gray-100 rounded-md transition"><i class="fas fa-users mr-2"></i> Friends</a></li>
                    <li><a href="#" class="block py-2 px-4 hover:bg-gray-100 rounded-md transition"><i class="fas fa-comments mr-2"></i> Messages</a></li>
                    <li><a href="#" class="block py-2 px-4 hover:bg-gray-100 rounded-md transition"><i class="fas fa-images mr-2"></i> Photos</a></li>
                    <li><a href="#" class="block py-2 px-4 hover:bg-gray-100 rounded-md transition"><i class="fas fa-video mr-2"></i> Videos</a></li>
                    <li><a href="#" class="block py-2 px-4 hover:bg-gray-100 rounded-md transition"><i class="fas fa-music mr-2"></i> Music</a></li>
                    <li><a href="#" class="block py-2 px-4 hover:bg-gray-100 rounded-md transition"><i class="fas fa-file-alt mr-2"></i> Documents</a></li>
                </ul>

                <h3 class="text-md font-semibold mt-6 mb-3 text-gray-800">Plugins</h3>
                <ul class="space-y-2">
                    <?php foreach ($plugins as $plugin): ?>
                        <li><a href="#" class="block py-2 px-4 hover:bg-gray-100 rounded-md transition"><i class="fas fa-plug mr-2"></i> <?= ucfirst($plugin) ?></a></li>
                    <?php endforeach; ?>
                    <?php if (empty($plugins)): ?>
                        <li class="text-gray-500 py-2 px-4">No plugins installed</li>
                    <?php endif; ?>
                </ul>
            </div>

            <!-- Main Content -->
            <div class="lg:col-span-3 space-y-6">
                <!-- Stats Cards -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="bg-white p-6 rounded-lg shadow-md">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-blue-100 text-blue-600 mr-4">
                                <i class="fas fa-users text-xl"></i>
                            </div>
                            <div>
                                <p class="text-gray-500">Friends</p>
                                <p class="text-2xl font-bold">1,248</p>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white p-6 rounded-lg shadow-md">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-green-100 text-green-600 mr-4">
                                <i class="fas fa-comment text-xl"></i>
                            </div>
                            <div>
                                <p class="text-gray-500">Messages</p>
                                <p class="text-2xl font-bold">24</p>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white p-6 rounded-lg shadow-md">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-purple-100 text-purple-600 mr-4">
                                <i class="fas fa-heart text-xl"></i>
                            </div>
                            <div>
                                <p class="text-gray-500">Likes</p>
                                <p class="text-2xl font-bold">5,692</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Utility Cards -->
                <div class="bg-white p-6 rounded-lg shadow-md">
                    <h2 class="text-xl font-semibold mb-4 text-gray-800">VK Utilities</h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition cursor-pointer">
                            <div class="text-blue-600 text-2xl mb-2"><i class="fas fa-search"></i></div>
                            <h3 class="font-medium">Friend Search</h3>
                            <p class="text-sm text-gray-500 mt-1">Find friends by various criteria</p>
                        </div>
                        <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition cursor-pointer">
                            <div class="text-green-600 text-2xl mb-2"><i class="fas fa-history"></i></div>
                            <h3 class="font-medium">Activity Tracker</h3>
                            <p class="text-sm text-gray-500 mt-1">Monitor friend activity</p>
                        </div>
                        <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition cursor-pointer">
                            <div class="text-yellow-600 text-2xl mb-2"><i class="fas fa-download"></i></div>
                            <h3 class="font-medium">Media Downloader</h3>
                            <p class="text-sm text-gray-500 mt-1">Download photos/videos</p>
                        </div>
                        <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition cursor-pointer">
                            <div class="text-red-600 text-2xl mb-2"><i class="fas fa-bell"></i></div>
                            <h3 class="font-medium">Notification Manager</h3>
                            <p class="text-sm text-gray-500 mt-1">Manage notifications</p>
                        </div>
                        <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition cursor-pointer">
                            <div class="text-indigo-600 text-2xl mb-2"><i class="fas fa-user-friends"></i></div>
                            <h3 class="font-medium">Group Manager</h3>
                            <p class="text-sm text-gray-500 mt-1">Manage groups and members</p>
                        </div>
                        <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition cursor-pointer">
                            <div class="text-pink-600 text-2xl mb-2"><i class="fas fa-chart-line"></i></div>
                            <h3 class="font-medium">Analytics</h3>
                            <p class="text-sm text-gray-500 mt-1">View profile statistics</p>
                        </div>
                    </div>
                </div>

                <!-- Plugin Area -->
                <div class="bg-white p-6 rounded-lg shadow-md">
                    <div class="flex justify-between items-center mb-4">
                        <h2 class="text-xl font-semibold text-gray-800">Plugin Management</h2>
                        <button id="addPluginBtn" class="bg-indigo-600 text-white px-4 py-2 rounded-md hover:bg-indigo-700 transition">
                            <i class="fas fa-plus mr-1"></i> Add Plugin
                        </button>
                    </div>
                    
                    <div id="pluginContainer" class="space-y-4">
                        <?php if (!empty($plugins)): ?>
                            <?php foreach ($plugins as $plugin): ?>
                                <div class="border border-gray-200 rounded-lg p-4">
                                    <div class="flex justify-between">
                                        <h3 class="font-medium"><?= ucfirst($plugin) ?> Plugin</h3>
                                        <button class="text-red-500 hover:text-red-700"><i class="fas fa-trash"></i></button>
                                    </div>
                                    <p class="text-sm text-gray-500 mt-2">This is the <?= $plugin ?> plugin functionality</p>
                                    <div class="mt-3">
                                        <!-- Plugin-specific UI would go here -->
                                        <div id="<?= $plugin ?>-content" class="plugin-content"></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center py-8 text-gray-500">
                                <i class="fas fa-plug text-4xl mb-2"></i>
                                <p>No plugins installed. Click "Add Plugin" to get started.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer class="bg-white border-t mt-8 py-6">
        <div class="container mx-auto px-4 text-center text-gray-600">
            <p>VK Dashboard &copy; <?= date('Y') ?> - All rights reserved</p>
        </div>
    </footer>

    <script src="js/main.js"></script>
</body>
</html>