<?php
/**
 * Delete Note API Endpoint
 * Task Manager Hub - PHP + MySQL Version
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../../config/config.php';
require_once '../../config/database.php';
require_once '../../includes/auth.php';

// Only allow DELETE requests
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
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
    // Get note ID from URL or JSON input
    $noteId = 0;
    
    // Try to get from URL parameter first
    if (isset($_GET['id'])) {
        $noteId = (int)$_GET['id'];
    } else {
        // Try to get from JSON input
        $input = json_decode(file_get_contents('php://input'), true);
        if ($input && isset($input['id'])) {
            $noteId = (int)$input['id'];
        }
    }
    
    if (!$noteId) {
        throw new Exception('Note ID is required');
    }
    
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
    $note = $checkStmt->fetch();
    
    if (!$note) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Note not found'
        ]);
        exit();
    }
    
    // Delete the note
    $deleteStmt = $conn->prepare("DELETE FROM notes WHERE id = ? AND user_id = ?");
    
    if ($deleteStmt->execute([$noteId, $userId])) {
        echo json_encode([
            'success' => true,
            'message' => 'Note deleted successfully',
            'data' => [
                'id' => $noteId,
                'deleted' => true
            ]
        ]);
        
        logEvent('info', 'Note deleted', [
            'user_id' => $userId,
            'note_id' => $noteId,
            'title' => $note['title'],
            'category' => $note['category'],
            'content_length' => strlen($note['content'])
        ]);
    } else {
        throw new Exception('Failed to delete note');
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'error' => APP_ENV === 'development' ? $e->getMessage() : 'Bad request'
    ]);
    
    logEvent('error', 'Failed to delete note', [
        'user_id' => getCurrentUserId(),
        'note_id' => $noteId ?? null,
        'error' => $e->getMessage()
    ]);
}
?>