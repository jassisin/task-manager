<?php
/**
 * Update Note API Endpoint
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
        throw new Exception('Valid note ID is required');
    }
    
    $noteId = (int)$input['id'];
    $database = new Database();
    $conn = $database->getConnection();
    
    if (!$conn) {
        throw new Exception('Database connection failed');
    }
    
    $userId = getCurrentUserId();
    
    // Check if note exists and belongs to user
    $checkStmt = $conn->prepare("
        SELECT id, title, content, category 
        FROM notes 
        WHERE id = ? AND user_id = ?
    ");
    $checkStmt->execute([$noteId, $userId]);
    $existingNote = $checkStmt->fetch();
    
    if (!$existingNote) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Note not found'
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
            throw new Exception('Note title cannot be empty');
        }
        if (strlen($title) > 255) {
            throw new Exception('Note title too long (max 255 characters)');
        }
        $updateFields[] = 'title = ?';
        $updateValues[] = sanitizeInput($title);
    }
    
    // Update content if provided
    if (isset($input['content'])) {
        $content = trim($input['content']);
        if (strlen($content) > 10000) {
            throw new Exception('Note content too long (max 10,000 characters)');
        }
        $updateFields[] = 'content = ?';
        $updateValues[] = sanitizeInput($content);
    }
    
    // Update category if provided
    if (isset($input['category'])) {
        $category = trim($input['category']);
        if (strlen($category) > 50) {
            throw new Exception('Category name too long (max 50 characters)');
        }
        $updateFields[] = 'category = ?';
        $updateValues[] = sanitizeInput($category);
    }
    
    if (empty($updateFields)) {
        throw new Exception('No fields to update');
    }
    
    // Add updated_at timestamp
    $updateFields[] = 'updated_at = NOW()';
    $updateValues[] = $noteId;
    $updateValues[] = $userId;
    
    // Build and execute update query
    $query = "
        UPDATE notes 
        SET " . implode(', ', $updateFields) . " 
        WHERE id = ? AND user_id = ?
    ";
    
    $stmt = $conn->prepare($query);
    
    if ($stmt->execute($updateValues)) {
        // Get the updated note
        $getQuery = "
            SELECT 
                id, title, content, category, 
                created_at, updated_at,
                CHAR_LENGTH(content) as character_count
            FROM notes 
            WHERE id = ? AND user_id = ?
        ";
        
        $getStmt = $conn->prepare($getQuery);
        $getStmt->execute([$noteId, $userId]);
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
            'message' => 'Note updated successfully',
            'data' => $formattedNote
        ]);
        
        logEvent('info', 'Note updated', [
            'user_id' => $userId,
            'note_id' => $noteId,
            'updated_fields' => array_keys($input),
            'title' => $note['title']
        ]);
    } else {
        throw new Exception('Failed to update note');
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'error' => APP_ENV === 'development' ? $e->getMessage() : 'Bad request'
    ]);
    
    logEvent('error', 'Failed to update note', [
        'user_id' => getCurrentUserId(),
        'note_id' => $noteId ?? null,
        'error' => $e->getMessage()
    ]);
}
?>