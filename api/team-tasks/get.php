<?php
/**
 * Get Team Tasks API Endpoint
 * Task Manager Hub - PHP + MySQL Version
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../../config/config.php';
require_once '../../config/database.php';
require_once '../../includes/auth.php';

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
    
    // Get query parameters
    $assignee = $_GET['assignee'] ?? '';
    $completed = $_GET['completed'] ?? '';
    $priority = $_GET['priority'] ?? '';
    $limit = min((int)($_GET['limit'] ?? DEFAULT_PAGE_SIZE), MAX_PAGE_SIZE);
    $offset = max(0, (int)($_GET['offset'] ?? 0));
    
    // Build query
    $whereConditions = ['user_id = ?'];
    $params = [$userId];
    
    if ($assignee && $assignee !== 'all') {
        $whereConditions[] = 'assignee = ?';
        $params[] = $assignee;
    }
    
    if ($completed !== '') {
        $whereConditions[] = 'completed = ?';
        $params[] = $completed === '1' ? 1 : 0;
    }
    
    if ($priority && $priority !== 'all') {
        $whereConditions[] = 'priority = ?';
        $params[] = $priority;
    }
    
    $whereClause = implode(' AND ', $whereConditions);
    
    // Get total count
    $countStmt = $conn->prepare("SELECT COUNT(*) as total FROM team_tasks WHERE $whereClause");
    $countStmt->execute($params);
    $totalCount = $countStmt->fetch()['total'];
    
    // Get tasks
    $stmt = $conn->prepare("
        SELECT id, text, completed, priority, assignee, created_at, updated_at
        FROM team_tasks 
        WHERE $whereClause
        ORDER BY created_at DESC
        LIMIT ? OFFSET ?
    ");
    
    $params[] = $limit;
    $params[] = $offset;
    $stmt->execute($params);
    $tasks = $stmt->fetchAll();
    
    // Format dates
    foreach ($tasks as &$task) {
        $task['id'] = (int)$task['id'];
        $task['completed'] = (bool)$task['completed'];
        $task['created_at'] = date('c', strtotime($task['created_at']));
        $task['updated_at'] = date('c', strtotime($task['updated_at']));
    }
    
    echo json_encode([
        'success' => true,
        'data' => [
            'tasks' => $tasks,
            'pagination' => [
                'total' => (int)$totalCount,
                'limit' => $limit,
                'offset' => $offset,
                'has_more' => ($offset + $limit) < $totalCount
            ]
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch team tasks',
        'error' => APP_ENV === 'development' ? $e->getMessage() : 'Internal server error'
    ]);
    
    logEvent('error', 'Failed to fetch team tasks', [
        'user_id' => getCurrentUserId(),
        'error' => $e->getMessage()
    ]);
}
?>