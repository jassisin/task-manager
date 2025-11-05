<?php
/**
 * Create Team Task API Endpoint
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
    $text = sanitizeInput($input['text'] ?? '');
    $assignee = sanitizeInput($input['assignee'] ?? '');
    $priority = sanitizeInput($input['priority'] ?? 'medium');
    
    if (empty($text)) {
        throw new Exception('Task text is required');
    }
    
    if (empty($assignee)) {
        throw new Exception('Assignee is required');
    }
    
    // Validate assignee
    $validAssignees = ['Goutam', 'Keerthana', 'Harmeet', 'Kunal', 'Vamsi', 'Other'];
    if (!in_array($assignee, $validAssignees)) {
        throw new Exception('Invalid assignee');
    }
    
    // Validate priority
    $validPriorities = ['low', 'medium', 'high'];
    if (!in_array($priority, $validPriorities)) {
        $priority = 'medium';
    }
    
    $database = new Database();
    $conn = $database->getConnection();
    
    if (!$conn) {
        throw new Exception('Database connection failed');
    }
    
    $userId = getCurrentUserId();
    
    // Insert new task
    $stmt = $conn->prepare("
        INSERT INTO team_tasks (user_id, text, assignee, priority, completed) 
        VALUES (?, ?, ?, ?, FALSE)
    ");
    
    if ($stmt->execute([$userId, $text, $assignee, $priority])) {
        $taskId = $conn->lastInsertId();
        
        // Get the created task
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
                'message' => 'Team task created successfully',
                'data' => $task
            ]);
            
            logEvent('info', 'Team task created', [
                'user_id' => $userId,
                'task_id' => $taskId,
                'assignee' => $assignee,
                'priority' => $priority
            ]);
        } else {
            throw new Exception('Failed to retrieve created task');
        }
    } else {
        throw new Exception('Failed to create team task');
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'error' => APP_ENV === 'development' ? $e->getMessage() : 'Bad request'
    ]);
    
    logEvent('error', 'Failed to create team task', [
        'user_id' => getCurrentUserId(),
        'error' => $e->getMessage(),
        'input' => $input ?? null
    ]);
}
?>