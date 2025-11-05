<?php
/**
 * Get Quick Access Links API Endpoint
 * Task Manager Hub - PHP + MySQL Version
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../../config/config.php';
require_once '../../config/database.php';
require_once '../../includes/auth.php';

// Only allow GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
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
    $database = new Database();
    $conn = $database->getConnection();
    
    if (!$conn) {
        throw new Exception('Database connection failed');
    }
    
    $userId = getCurrentUserId();
    
    // Get filter parameters
    $category = isset($_GET['category']) ? trim($_GET['category']) : '';
    $isActive = isset($_GET['active']) ? (bool)$_GET['active'] : null;
    
    // Build query conditions
    $whereConditions = ['user_id = ?'];
    $params = [$userId];
    
    // Add category filter
    if (!empty($category)) {
        $whereConditions[] = 'category = ?';
        $params[] = $category;
    }
    
    // Add active filter
    if ($isActive !== null) {
        $whereConditions[] = 'is_active = ?';
        $params[] = $isActive ? 1 : 0;
    }
    
    $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
    
    // Get links ordered by display_order
    $query = "
        SELECT 
            id, title, description, category, icon, urls, 
            display_order, is_active, created_at, updated_at
        FROM quick_access_links 
        $whereClause 
        ORDER BY display_order ASC, created_at ASC
    ";
    
    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    $links = $stmt->fetchAll();
    
    // Format the response
    $formattedLinks = array_map(function($link) {
        return [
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
    }, $links);
    
    // Get categories for filter dropdown
    $categoriesQuery = "
        SELECT DISTINCT category 
        FROM quick_access_links 
        WHERE user_id = ? AND is_active = 1
        ORDER BY category
    ";
    $categoriesStmt = $conn->prepare($categoriesQuery);
    $categoriesStmt->execute([$userId]);
    $categories = $categoriesStmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Check if user has no links and needs default initialization
    $needsDefaultLinks = empty($formattedLinks);
    
    echo json_encode([
        'success' => true,
        'data' => $formattedLinks,
        'categories' => $categories,
        'needs_default_links' => $needsDefaultLinks,
        'total_count' => count($formattedLinks),
        'filters' => [
            'category' => $category,
            'active' => $isActive
        ]
    ]);
    
    logEvent('info', 'Quick access links retrieved', [
        'user_id' => $userId,
        'count' => count($formattedLinks),
        'category' => $category,
        'needs_defaults' => $needsDefaultLinks
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to retrieve quick access links',
        'error' => APP_ENV === 'development' ? $e->getMessage() : 'Internal server error'
    ]);
    
    logEvent('error', 'Failed to retrieve quick access links', [
        'user_id' => getCurrentUserId(),
        'error' => $e->getMessage()
    ]);
}
?>