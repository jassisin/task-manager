<?php
/**
 * Delete Time Tracker Activity API Endpoint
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
    // Get activity ID from URL or JSON input
    $activityId = 0;
    
    // Try to get from URL parameter first
    if (isset($_GET['id'])) {
        $activityId = (int)$_GET['id'];
    } else {
        // Try to get from JSON input
        $input = json_decode(file_get_contents('php://input'), true);
        if ($input && isset($input['id'])) {
            $activityId = (int)$input['id'];
        }
    }
    
    if (!$activityId) {
        throw new Exception('Activity ID is required');
    }
    
    $database = new Database();
    $conn = $database->getConnection();
    
    if (!$conn) {
        throw new Exception('Database connection failed');
    }
    
    $userId = getCurrentUserId();
    
    // Check if activity exists and belongs to user
    $checkStmt = $conn->prepare("
        SELECT id, name, start_time, end_time, activity_date, category, description, duration_minutes
        FROM time_tracker_activities 
        WHERE id = ? AND user_id = ?
    ");
    $checkStmt->execute([$activityId, $userId]);
    $activity = $checkStmt->fetch();
    
    if (!$activity) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Time tracker activity not found'
        ]);
        exit();
    }
    
    // Delete the activity
    $deleteStmt = $conn->prepare("DELETE FROM time_tracker_activities WHERE id = ? AND user_id = ?");
    
    if ($deleteStmt->execute([$activityId, $userId])) {
        echo json_encode([
            'success' => true,
            'message' => 'Time tracker activity deleted successfully',
            'data' => [
                'id' => $activityId,
                'deleted' => true
            ]
        ]);
        
        logEvent('info', 'Time tracker activity deleted', [
            'user_id' => $userId,
            'activity_id' => $activityId,
            'name' => $activity['name'],
            'category' => $activity['category'],
            'duration_minutes' => $activity['duration_minutes'],
            'activity_date' => $activity['activity_date']
        ]);
    } else {
        throw new Exception('Failed to delete time tracker activity');
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'error' => APP_ENV === 'development' ? $e->getMessage() : 'Bad request'
    ]);
    
    logEvent('error', 'Failed to delete time tracker activity', [
        'user_id' => getCurrentUserId(),
        'activity_id' => $activityId ?? null,
        'error' => $e->getMessage()
    ]);
}
?>