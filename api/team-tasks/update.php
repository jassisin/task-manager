<?php
/**
 * Update Team Task API Endpoint
 * Task Manager Hub - PHP + MySQL Version
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: PUT, PATCH');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../../config/config.php';
require_once '../../config/database.php';
require_once '../../includes/auth.php';

// Only allow PUT/PATCH requests
if (!in_array($_SERVER['REQUEST_METHOD'], ['PUT', 'PATCH'])) {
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
    $taskId = (int)($input['id'] ?? 0);
    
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
    $checkStmt = $conn->prepare("SELECT id FROM team_tasks WHERE id = ? AND user_id = ?");
    $checkStmt->execute([$taskId, $userId]);
    
    if (!$checkStmt->fetch()) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Team task not found'
        ]);
        exit();
    }
    
    // Build update query dynamically
    $updateFields = [];
    $params = [];
    
    if (isset($input['text'])) {
        $text = sanitizeInput($input['text']);
        if (empty($text)) {
            throw new Exception('Task text cannot be empty');
        }
        $updateFields[] = 'text = ?';
        $params[] = $text;
    }
    
    if (isset($input['completed'])) {
        $updateFields[] = 'completed = ?';
        $params[] = $input['completed'] ? 1 : 0;
    }
    
    if (isset($input['priority'])) {
        $priority = sanitizeInput($input['priority']);
        $validPriorities = ['low', 'medium', 'high'];
        if (in_array($priority, $validPriorities)) {
            $updateFields[] = 'priority = ?';
            $params[] = $priority;
        }
    }
    
    if (isset($input['assignee'])) {
        $assignee = sanitizeInput($input['assignee']);
        $validAssignees = ['Goutam', 'Keerthana', 'Harmeet', 'Kunal', 'Vamsi', 'Other'];
        if (in_array($assignee, $validAssignees)) {
            $updateFields[] = 'assignee = ?';
            $params[] = $assignee;
        } else {
            throw new Exception('Invalid assignee');
        }
    }
    
    if (empty($updateFields)) {
        throw new Exception('No valid fields to update');
    }
    
    // Add task ID to params
    $params[] = $taskId;
    
    // Update task
    $updateQuery = "UPDATE team_tasks SET " . implode(', ', $updateFields) . " WHERE id = ?";
    $updateStmt = $conn->prepare($updateQuery);
    
    if ($updateStmt->execute($params)) {
        // Get updated task
        $selectStmt = $conn->prepare("
            SELECT id, text, completed, priority, assignee, created_at, updated_at
            FROM team_tasks 
            WHERE id = ?
        ");
        $selectStmt->execute([$taskId]);
        $task = $selectStmt->fetch();
        
        if ($task) {
            // Format response
            $task['id'] = (int)$task['id'];
            $task['completed'] = (bool)$task['completed'];
            $task['created_at'] = date('c', strtotime($task['created_at']));
            $task['updated_at'] = date('c', strtotime($task['updated_at']));
            
            echo json_encode([
                'success' => true,
                'message' => 'Team task updated successfully',
                'data' => $task
            ]);
            
            logEvent('info', 'Team task updated', [
                'user_id' => $userId,
                'task_id' => $taskId,
                'updated_fields' => array_keys($input)
            ]);
        } else {
            throw new Exception('Failed to retrieve updated task');
        }
    } else {
        throw new Exception('Failed to update team task');
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'error' => APP_ENV === 'development' ? $e->getMessage() : 'Bad request'
    ]);
    
    logEvent('error', 'Failed to update team task', [
        'user_id' => getCurrentUserId(),
        'error' => $e->getMessage(),
        'input' => $input ?? null
    ]);
}
?>