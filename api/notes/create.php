<?php
/**
 * Create Note API Endpoint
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
        throw new Exception('Note title is required');
    }
    
    if (!isset($input['content'])) {
        throw new Exception('Note content is required');
    }
    
    $title = trim($input['title']);
    $content = trim($input['content']);
    $category = isset($input['category']) ? trim($input['category']) : '';
    
    // Validate input lengths
    if (strlen($title) > 255) {
        throw new Exception('Note title too long (max 255 characters)');
    }
    
    if (strlen($content) > 10000) {
        throw new Exception('Note content too long (max 10,000 characters)');
    }
    
    if (strlen($category) > 50) {
        throw new Exception('Category name too long (max 50 characters)');
    }
    
    // Sanitize inputs
    $title = sanitizeInput($title);
    $content = sanitizeInput($content);
    $category = sanitizeInput($category);
    
    $database = new Database();
    $conn = $database->getConnection();
    
    if (!$conn) {
        throw new Exception('Database connection failed');
    }
    
    $userId = getCurrentUserId();
    
    // Check if user has reached note limit (optional)
    $countStmt = $conn->prepare("SELECT COUNT(*) as count FROM notes WHERE user_id = ?");
    $countStmt->execute([$userId]);
    $noteCount = $countStmt->fetch()['count'];
    
    if ($noteCount >= 1000) { // Reasonable limit
        throw new Exception('Note limit reached (1000 notes maximum)');
    }
    
    // Insert new note
    $query = "
        INSERT INTO notes (user_id, title, content, category, created_at, updated_at) 
        VALUES (?, ?, ?, ?, NOW(), NOW())
    ";
    
    $stmt = $conn->prepare($query);
    
    if ($stmt->execute([$userId, $title, $content, $category])) {
        $noteId = $conn->lastInsertId();
        
        // Get the created note
        $getQuery = "
            SELECT 
                id, title, content, category, 
                created_at, updated_at,
                CHAR_LENGTH(content) as character_count
            FROM notes 
            WHERE id = ?
        ";
        
        $getStmt = $conn->prepare($getQuery);
        $getStmt->execute([$noteId]);
        $note = $getStmt->fetch();
        
        $formattedNote = [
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
        
        echo json_encode([
            'success' => true,
            'message' => 'Note created successfully',
            'data' => $formattedNote
        ]);
        
        logEvent('info', 'Note created', [
            'user_id' => $userId,
            'note_id' => $noteId,
            'title' => $title,
            'category' => $category,
            'content_length' => strlen($content)
        ]);
    } else {
        throw new Exception('Failed to create note');
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'error' => APP_ENV === 'development' ? $e->getMessage() : 'Bad request'
    ]);
    
    logEvent('error', 'Failed to create note', [
        'user_id' => getCurrentUserId(),
        'error' => $e->getMessage(),
        'input' => $input ?? null
    ]);
}
?>