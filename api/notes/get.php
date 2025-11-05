<?php
/**
 * Get Notes API Endpoint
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
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    $category = isset($_GET['category']) ? trim($_GET['category']) : '';
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
    $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
    $sortBy = isset($_GET['sort']) ? $_GET['sort'] : 'updated_at';
    $sortOrder = isset($_GET['order']) && $_GET['order'] === 'asc' ? 'ASC' : 'DESC';
    
    // Validate sort field
    $allowedSortFields = ['title', 'created_at', 'updated_at', 'category'];
    if (!in_array($sortBy, $allowedSortFields)) {
        $sortBy = 'updated_at';
    }
    
    // Build query
    $whereConditions = ['user_id = ?'];
    $params = [$userId];
    
    // Add search condition
    if (!empty($search)) {
        $whereConditions[] = '(title LIKE ? OR content LIKE ?)';
        $searchParam = '%' . $search . '%';
        $params[] = $searchParam;
        $params[] = $searchParam;
    }
    
    // Add category filter
    if (!empty($category)) {
        $whereConditions[] = 'category = ?';
        $params[] = $category;
    }
    
    $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
    
    // Get total count for pagination
    $countQuery = "SELECT COUNT(*) as total FROM notes $whereClause";
    $countStmt = $conn->prepare($countQuery);
    $countStmt->execute($params);
    $totalCount = $countStmt->fetch()['total'];
    
    // Get notes with pagination
    $query = "
        SELECT 
            id, title, content, category, 
            created_at, updated_at,
            CHAR_LENGTH(content) as character_count
        FROM notes 
        $whereClause 
        ORDER BY $sortBy $sortOrder 
        LIMIT ? OFFSET ?
    ";
    
    $params[] = $limit;
    $params[] = $offset;
    
    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    $notes = $stmt->fetchAll();
    
    // Format the response
    $formattedNotes = array_map(function($note) {
        return [
            'id' => (int)$note['id'],
            'title' => $note['title'],
            'content' => $note['content'],
            'category' => $note['category'],
            'character_count' => (int)$note['character_count'],
            'created_at' => $note['created_at'],
            'updated_at' => $note['updated_at'],
            'preview' => strlen($note['content']) > 150 
                ? substr($note['content'], 0, 150) . '...' 
                : $note['content']
        ];
    }, $notes);
    
    // Get categories for filter dropdown
    $categoriesQuery = "
        SELECT DISTINCT category 
        FROM notes 
        WHERE user_id = ? AND category IS NOT NULL AND category != ''
        ORDER BY category
    ";
    $categoriesStmt = $conn->prepare($categoriesQuery);
    $categoriesStmt->execute([$userId]);
    $categories = $categoriesStmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo json_encode([
        'success' => true,
        'data' => $formattedNotes,
        'pagination' => [
            'total' => (int)$totalCount,
            'limit' => $limit,
            'offset' => $offset,
            'has_more' => ($offset + $limit) < $totalCount
        ],
        'categories' => $categories,
        'filters' => [
            'search' => $search,
            'category' => $category,
            'sort' => $sortBy,
            'order' => strtolower($sortOrder)
        ]
    ]);
    
    logEvent('info', 'Notes retrieved', [
        'user_id' => $userId,
        'count' => count($formattedNotes),
        'search' => $search,
        'category' => $category
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to retrieve notes',
        'error' => APP_ENV === 'development' ? $e->getMessage() : 'Internal server error'
    ]);
    
    logEvent('error', 'Failed to retrieve notes', [
        'user_id' => getCurrentUserId(),
        'error' => $e->getMessage()
    ]);
}
?>