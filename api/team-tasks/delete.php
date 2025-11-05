<?php
/**
 * Delete Team Task API Endpoint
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
    // Get task ID from URL or JSON input
    $taskId = 0;
    
    // Try to get from URL parameter first
    if (isset($_GET['id'])) {
        $taskId = (int)$_GET['id'];
    } else {
        // Try to get from JSON input
        $input = json_decode(file_get_contents('php://input'), true);
        if ($input && isset($input['id'])) {
            $taskId = (int)$input['id'];
        }
    }
    
    if (!$taskId) {
        throw new Exception('Task ID is required');
    }
    
    $database = new Database();
    $conn = $database->getConnection();
    
    if (!$conn) {
        throw new Exception('Database connection failed');
    }
    
    $userId = getCurrentUserId();
    
    // Check if task exists and belongs to user
    $checkStmt = $conn->prepare("
        SELECT id, text, assignee 
        FROM team_tasks 
        WHERE id = ? AND user_id = ?
    ");
    $checkStmt->execute([$taskId, $userId]);
    $task = $checkStmt->fetch();
    
    if (!$task) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Team task not found'
        ]);
        exit();
    }
    
    // Delete the task
    $deleteStmt = $conn->prepare("DELETE FROM team_tasks WHERE id = ? AND user_id = ?");
    
    if ($deleteStmt->execute([$taskId, $userId])) {
        echo json_encode([
            'success' => true,
            'message' => 'Team task deleted successfully',
            'data' => [
                'id' => $taskId,
                'deleted' => true
            ]
        ]);
        
        logEvent('info', 'Team task deleted', [
            'user_id' => $userId,
            'task_id' => $taskId,
            'task_text' => $task['text'],
            'assignee' => $task['assignee']
        ]);
    } else {
        throw new Exception('Failed to delete team task');
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'error' => APP_ENV === 'development' ? $e->getMessage() : 'Bad request'
    ]);
    
    logEvent('error', 'Failed to delete team task', [
        'user_id' => getCurrentUserId(),
        'task_id' => $taskId ?? null,
        'error' => $e->getMessage()
    ]);
}
?>