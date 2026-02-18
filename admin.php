<?php
include_once 'config.php';
include_once 'functions.php';

$message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_category'])) {
        $categoryName = trim($_POST['category_name']);
        if (!empty($categoryName)) {
            if (addCategory($categoryName)) {
                $message = "Category added successfully!";
            } else {
                $message = "Error adding category.";
            }
        } else {
            $message = "Category name cannot be empty.";
        }
    } elseif (isset($_POST['add_link'])) {
        $title = trim($_POST['title']);
        $url = trim($_POST['url']);
        $description = trim($_POST['description']);
        $additionalInfo = trim($_POST['additional_info']);
        $categoryId = $_POST['category_id'];
        
        if (!empty($title) && !empty($url)) {
            if (filter_var($url, FILTER_VALIDATE_URL)) {
                if (addLink($title, $url, $description, $additionalInfo, $categoryId)) {
                    $message = "Link added successfully!";
                } else {
                    $message = "Error adding link.";
                }
            } else {
                $message = "Invalid URL format.";
            }
        } else {
            $message = "Title and URL cannot be empty.";
        }
    } elseif (isset($_GET['delete_link'])) {
        $linkId = $_GET['delete_link'];
        if (deleteLink($linkId)) {
            $message = "Link deleted successfully!";
        } else {
            $message = "Error deleting link.";
        }
    } elseif (isset($_GET['delete_category'])) {
        $categoryId = $_GET['delete_category'];
        // Check if category has links
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM links WHERE category_id = ?");
        $stmt->execute([$categoryId]);
        $count = $stmt->fetchColumn();
        
        if ($count > 0) {
            $message = "Cannot delete category with existing links. Delete links first.";
        } else {
            if (deleteCategory($categoryId)) {
                $message = "Category deleted successfully!";
            } else {
                $message = "Error deleting category.";
            }
        }
    }
}

$categories = getCategories();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Link Catalog</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100 p-4">
    <div class="max-w-6xl mx-auto">
        <header class="mb-6">
            <h1 class="text-3xl font-bold mb-2">Admin Panel</h1>
            <a href="index.php" class="text-blue-500 hover:text-blue-700">
                <i class="fas fa-arrow-left"></i> Back to Catalog
            </a>
        </header>

        <?php if ($message): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Add Category Form -->
            <div class="bg-white p-6 rounded-lg shadow-md">
                <h2 class="text-xl font-bold mb-4">Add New Category</h2>
                <form method="post">
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="category_name">
                            Category Name
                        </label>
                        <input type="text" name="category_name" id="category_name" 
                               class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                               required>
                    </div>
                    <button type="submit" name="add_category" 
                            class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                        Add Category
                    </button>
                </form>
            </div>

            <!-- Add Link Form -->
            <div class="bg-white p-6 rounded-lg shadow-md">
                <h2 class="text-xl font-bold mb-4">Add New Link</h2>
                <form method="post">
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="title">
                            Title *
                        </label>
                        <input type="text" name="title" id="title" 
                               class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                               required>
                    </div>
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="url">
                            URL *
                        </label>
                        <input type="url" name="url" id="url" 
                               class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                               required>
                    </div>
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="description">
                            Description
                        </label>
                        <textarea name="description" id="description" 
                                  class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                                  rows="3"></textarea>
                    </div>
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="additional_info">
                            Additional Info
                        </label>
                        <input type="text" name="additional_info" id="additional_info" 
                               class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                    </div>
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="category_id">
                            Category *
                        </label>
                        <select name="category_id" id="category_id" 
                                class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                                required>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>">
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" name="add_link" 
                            class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                        Add Link
                    </button>
                </form>
            </div>
        </div>

        <!-- Manage Categories and Links -->
        <div class="mt-8 bg-white p-6 rounded-lg shadow-md">
            <h2 class="text-xl font-bold mb-4">Manage Categories and Links</h2>
            
            <?php foreach ($categories as $category): ?>
                <div class="mb-6 border-b pb-6">
                    <div class="flex justify-between items-center mb-3">
                        <h3 class="text-lg font-semibold"><?php echo htmlspecialchars($category['name']); ?></h3>
                        <a href="?delete_category=<?php echo $category['id']; ?>" 
                           onclick="return confirm('Are you sure you want to delete this category? This action cannot be undone.')"
                           class="text-red-500 hover:text-red-700">
                            <i class="fas fa-trash"></i> Delete Category
                        </a>
                    </div>
                    
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Title</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">URL</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php 
                                $links = getCategoryLinks($category['id']);
                                foreach ($links as $link): ?>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($link['title']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <a href="<?php echo htmlspecialchars($link['url']); ?>" target="_blank" class="text-blue-500 hover:text-blue-700">
                                                <?php echo htmlspecialchars($link['url']); ?>
                                            </a>
                                        </td>
                                        <td class="px-6 py-4"><?php echo htmlspecialchars($link['description']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <a href="?delete_link=<?php echo $link['id']; ?>" 
                                               onclick="return confirm('Are you sure you want to delete this link?')"
                                               class="text-red-500 hover:text-red-700 mr-3">
                                                <i class="fas fa-trash"></i> Delete
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>
</html>