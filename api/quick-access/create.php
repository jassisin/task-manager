<?php
/**
 * Create Quick Access Link API Endpoint
 * Task Manager Hub - PHP + MySQL Version
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../../config/config.php';
require_once '../../config/database.php';
require_once '../../includes/auth.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed'
    ]);
    exit();
}

// Start session and check authentication
startSession();

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Authentication required'
    ]);
    exit();
}

try {
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Invalid JSON input');
    }
    
    // Validate required fields
    if (!isset($input['title']) || empty(trim($input['title']))) {
        throw new Exception('Link title is required');
    }
    
    if (!isset($input['category']) || empty(trim($input['category']))) {
        throw new Exception('Category is required');
    }
    
    if (!isset($input['icon']) || empty(trim($input['icon']))) {
        throw new Exception('Icon is required');
    }
    
    if (!isset($input['urls']) || !is_array($input['urls']) || empty($input['urls'])) {
        throw new Exception('At least one URL is required');
    }
    
    $title = trim($input['title']);
    $description = isset($input['description']) ? trim($input['description']) : '';
    $category = trim($input['category']);
    $icon = trim($input['icon']);
    $urls = $input['urls'];
    $displayOrder = isset($input['display_order']) ? (int)$input['display_order'] : 0;
    $isActive = isset($input['is_active']) ? (bool)$input['is_active'] : true;
    
    // Validate input lengths
    if (strlen($title) > 100) {
        throw new Exception('Title too long (max 100 characters)');
    }
    
    if (strlen($description) > 1000) {
        throw new Exception('Description too long (max 1000 characters)');
    }
    
    if (strlen($category) > 50) {
        throw new Exception('Category name too long (max 50 characters)');
    }
    
    if (strlen($icon) > 100) {
        throw new Exception('Icon class too long (max 100 characters)');
    }
    
    // Validate URLs array
    foreach ($urls as $urlItem) {
        if (!is_array($urlItem) || !isset($urlItem['name']) || !isset($urlItem['url'])) {
            throw new Exception('Invalid URL format. Each URL must have "name" and "url" fields');
        }
        
        if (empty(trim($urlItem['name'])) || empty(trim($urlItem['url']))) {
            throw new Exception('URL name and URL cannot be empty');
        }
        
        // Basic URL validation
        if (!filter_var($urlItem['url'], FILTER_VALIDATE_URL) && !preg_match('/^[a-zA-Z0-9\-_.\/]+\.php$/', $urlItem['url'])) {
            throw new Exception('Invalid URL format: ' . $urlItem['url']);
        }
    }
    
    // Sanitize inputs
    $title = sanitizeInput($title);
    $description = sanitizeInput($description);
    $category = sanitizeInput($category);
    $icon = sanitizeInput($icon);
    
    $database = new Database();
    $conn = $database->getConnection();
    
    if (!$conn) {
        throw new Exception('Database connection failed');
    }
    
    $userId = getCurrentUserId();
    
    // Check user's link limit (optional)
    $countStmt = $conn->prepare("SELECT COUNT(*) as count FROM quick_access_links WHERE user_id = ?");
    $countStmt->execute([$userId]);
    $linkCount = $countStmt->fetch()['count'];
    
    if ($linkCount >= 50) { // Reasonable limit
        throw new Exception('Link limit reached (50 links maximum)');
    }
    
    // If no display_order specified, set to next available
    if ($displayOrder === 0) {
        $maxOrderStmt = $conn->prepare("SELECT COALESCE(MAX(display_order), 0) + 1 as next_order FROM quick_access_links WHERE user_id = ?");
        $maxOrderStmt->execute([$userId]);
        $displayOrder = $maxOrderStmt->fetch()['next_order'];
    }
    
    // Insert new link
    $query = "
        INSERT INTO quick_access_links (
            user_id, title, description, category, icon, urls, 
            display_order, is_active, created_at, updated_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
    ";
    
    $stmt = $conn->prepare($query);
    $urlsJson = json_encode($urls);
    
    if ($stmt->execute([$userId, $title, $description, $category, $icon, $urlsJson, $displayOrder, $isActive ? 1 : 0])) {
        $linkId = $conn->lastInsertId();
        
        // Get the created link
        $getQuery = "
            SELECT 
                id, title, description, category, icon, urls, 
                display_order, is_active, created_at, updated_at
            FROM quick_access_links 
            WHERE id = ?
        ";
        
        $getStmt = $conn->prepare($getQuery);
        $getStmt->execute([$linkId]);
        $link = $getStmt->fetch();
        
        $formattedLink = [
            'id' => (int)$link['id'],
            'title' => $link['title'],
            'description' => $link['description'],
            'category' => $link['category'],
            'icon' => $link['icon'],
            'urls' => json_decode($link['urls'], true),
            'display_order' => (int)$link['display_order'],
            'is_active' => (bool)$link['is_active'],
            'created_at' => $link['created_at'],
            'updated_at' => $link['updated_at']
        ];
        
        echo json_encode([
            'success' => true,
            'message' => 'Quick access link created successfully',
            'data' => $formattedLink
        ]);
        
        logEvent('info', 'Quick access link created', [
            'user_id' => $userId,
            'link_id' => $linkId,
            'title' => $title,
            'category' => $category,
            'url_count' => count($urls)
        ]);
    } else {
        throw new Exception('Failed to create quick access link');
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'error' => APP_ENV === 'development' ? $e->getMessage() : 'Bad request'
    ]);
    
    logEvent('error', 'Failed to create quick access link', [
        'user_id' => getCurrentUserId(),
        'error' => $e->getMessage(),
        'input' => $input ?? null
    ]);
}
?>