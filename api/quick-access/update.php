<?php
/**
 * Update Quick Access Link API Endpoint
 * Task Manager Hub - PHP + MySQL Version
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: PUT');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../../config/config.php';
require_once '../../config/database.php';
require_once '../../includes/auth.php';

// Only allow PUT requests
if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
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
    if (!isset($input['id']) || !is_numeric($input['id'])) {
        throw new Exception('Valid link ID is required');
    }
    
    $linkId = (int)$input['id'];
    $database = new Database();
    $conn = $database->getConnection();
    
    if (!$conn) {
        throw new Exception('Database connection failed');
    }
    
    $userId = getCurrentUserId();
    
    // Check if link exists and belongs to user
    $checkStmt = $conn->prepare("
        SELECT id, title, description, category, icon, urls, display_order, is_active
        FROM quick_access_links 
        WHERE id = ? AND user_id = ?
    ");
    $checkStmt->execute([$linkId, $userId]);
    $existingLink = $checkStmt->fetch();
    
    if (!$existingLink) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Quick access link not found'
        ]);
        exit();
    }
    
    // Prepare update data
    $updateFields = [];
    $updateValues = [];
    
    // Update title if provided
    if (isset($input['title'])) {
        $title = trim($input['title']);
        if (empty($title)) {
            throw new Exception('Link title cannot be empty');
        }
        if (strlen($title) > 100) {
            throw new Exception('Title too long (max 100 characters)');
        }
        $updateFields[] = 'title = ?';
        $updateValues[] = sanitizeInput($title);
    }
    
    // Update description if provided
    if (isset($input['description'])) {
        $description = trim($input['description']);
        if (strlen($description) > 1000) {
            throw new Exception('Description too long (max 1000 characters)');
        }
        $updateFields[] = 'description = ?';
        $updateValues[] = sanitizeInput($description);
    }
    
    // Update category if provided
    if (isset($input['category'])) {
        $category = trim($input['category']);
        if (empty($category)) {
            throw new Exception('Category cannot be empty');
        }
        if (strlen($category) > 50) {
            throw new Exception('Category name too long (max 50 characters)');
        }
        $updateFields[] = 'category = ?';
        $updateValues[] = sanitizeInput($category);
    }
    
    // Update icon if provided
    if (isset($input['icon'])) {
        $icon = trim($input['icon']);
        if (empty($icon)) {
            throw new Exception('Icon cannot be empty');
        }
        if (strlen($icon) > 100) {
            throw new Exception('Icon class too long (max 100 characters)');
        }
        $updateFields[] = 'icon = ?';
        $updateValues[] = sanitizeInput($icon);
    }
    
    // Update URLs if provided
    if (isset($input['urls'])) {
        $urls = $input['urls'];
        if (!is_array($urls) || empty($urls)) {
            throw new Exception('At least one URL is required');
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
        
        $updateFields[] = 'urls = ?';
        $updateValues[] = json_encode($urls);
    }
    
    // Update display_order if provided
    if (isset($input['display_order'])) {
        $displayOrder = (int)$input['display_order'];
        $updateFields[] = 'display_order = ?';
        $updateValues[] = $displayOrder;
    }
    
    // Update is_active if provided
    if (isset($input['is_active'])) {
        $isActive = (bool)$input['is_active'];
        $updateFields[] = 'is_active = ?';
        $updateValues[] = $isActive ? 1 : 0;
    }
    
    if (empty($updateFields)) {
        throw new Exception('No fields to update');
    }
    
    // Add updated_at timestamp
    $updateFields[] = 'updated_at = NOW()';
    $updateValues[] = $linkId;
    $updateValues[] = $userId;
    
    // Build and execute update query
    $query = "
        UPDATE quick_access_links 
        SET " . implode(', ', $updateFields) . " 
        WHERE id = ? AND user_id = ?
    ";
    
    $stmt = $conn->prepare($query);
    
    if ($stmt->execute($updateValues)) {
        // Get the updated link
        $getQuery = "
            SELECT 
                id, title, description, category, icon, urls, 
                display_order, is_active, created_at, updated_at
            FROM quick_access_links 
            WHERE id = ? AND user_id = ?
        ";
        
        $getStmt = $conn->prepare($getQuery);
        $getStmt->execute([$linkId, $userId]);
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
            'message' => 'Quick access link updated successfully',
            'data' => $formattedLink
        ]);
        
        logEvent('info', 'Quick access link updated', [
            'user_id' => $userId,
            'link_id' => $linkId,
            'updated_fields' => array_keys($input),
            'title' => $link['title']
        ]);
    } else {
        throw new Exception('Failed to update quick access link');
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'error' => APP_ENV === 'development' ? $e->getMessage() : 'Bad request'
    ]);
    
    logEvent('error', 'Failed to update quick access link', [
        'user_id' => getCurrentUserId(),
        'link_id' => $linkId ?? null,
        'error' => $e->getMessage()
    ]);
}
?>