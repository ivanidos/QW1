<?php
// Helper functions

function getCategories() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getCategoryLinks($categoryId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM links WHERE category_id = ? ORDER BY title");
    $stmt->execute([$categoryId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getFaviconUrl($url) {
    // Parse the domain from URL
    $parsedUrl = parse_url($url);
    $domain = $parsedUrl['scheme'] . '://' . $parsedUrl['host'];
    
    // Check if the URL ends with '/' and remove it if it does
    if (substr($domain, -1) == '/') {
        $domain = rtrim($domain, '/');
    }
    
    // First try the standard favicon.ico path
    $faviconUrl = $domain . '/favicon.ico';
    
    // Validate that the favicon exists by checking headers
    $headers = @get_headers($faviconUrl);
    if (!$headers || strpos($headers[0], '200') === false) {
        // If favicon.ico doesn't exist, try other common locations
        $possiblePaths = ['/favicon.png', '/apple-touch-icon.png', '/apple-touch-icon-precomposed.png'];
        
        foreach ($possiblePaths as $path) {
            $tempFaviconUrl = $domain . $path;
            $headers = @get_headers($tempFaviconUrl);
            if ($headers && strpos($headers[0], '200') !== false) {
                $faviconUrl = $tempFaviconUrl;
                break;
            }
        }
    }
    
    return $faviconUrl;
}

function addCategory($name) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("INSERT INTO categories (name) VALUES (?)");
        $stmt->execute([$name]);
        return true;
    } catch (Exception $e) {
        return false;
    }
}

function addLink($title, $url, $description, $additionalInfo, $categoryId) {
    global $pdo;
    
    // Get the favicon URL
    $faviconUrl = getFaviconUrl($url);
    
    try {
        $stmt = $pdo->prepare("INSERT INTO links (title, url, description, additional_info, favicon_url, category_id) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $url, $description, $additionalInfo, $faviconUrl, $categoryId]);
        return true;
    } catch (Exception $e) {
        return false;
    }
}

function deleteLink($id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("DELETE FROM links WHERE id = ?");
        $stmt->execute([$id]);
        return true;
    } catch (Exception $e) {
        return false;
    }
}

function deleteCategory($id) {
    global $pdo;
    try {
        // First delete all links in this category
        $stmt = $pdo->prepare("DELETE FROM links WHERE category_id = ?");
        $stmt->execute([$id]);
        
        // Then delete the category itself
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->execute([$id]);
        return true;
    } catch (Exception $e) {
        return false;
    }
}
?>