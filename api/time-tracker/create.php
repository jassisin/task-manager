<?php
/**
 * Create Time Tracker Activity API Endpoint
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
    $requiredFields = ['name', 'start_time', 'end_time', 'activity_date', 'category'];
    foreach ($requiredFields as $field) {
        if (!isset($input[$field]) || empty(trim($input[$field]))) {
            throw new Exception("Field '$field' is required");
        }
    }
    
    $name = trim($input['name']);
    $startTime = trim($input['start_time']);
    $endTime = trim($input['end_time']);
    $activityDate = trim($input['activity_date']);
    $category = trim($input['category']);
    $description = isset($input['description']) ? trim($input['description']) : '';
    
    // Validate input lengths
    if (strlen($name) > 200) {
        throw new Exception('Activity name too long (max 200 characters)');
    }
    
    if (strlen($description) > 1000) {
        throw new Exception('Description too long (max 1000 characters)');
    }
    
    // Validate time format (HH:MM)
    if (!preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/', $startTime)) {
        throw new Exception('Invalid start time format (use HH:MM)');
    }
    
    if (!preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/', $endTime)) {
        throw new Exception('Invalid end time format (use HH:MM)');
    }
    
    // Validate date format
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $activityDate)) {
        throw new Exception('Invalid date format (use YYYY-MM-DD)');
    }
    
    // Validate that date is not in the future
    if (strtotime($activityDate) > strtotime('today')) {
        throw new Exception('Activity date cannot be in the future');
    }
    
    // Validate category
    $validCategories = ['meeting', 'coding', 'review', 'documentation', 'planning', 'learning', 'break', 'other'];
    if (!in_array($category, $validCategories)) {
        throw new Exception('Invalid category');
    }
    
    // Validate time logic (end time should be after start time)
    $startTimestamp = strtotime($activityDate . ' ' . $startTime);
    $endTimestamp = strtotime($activityDate . ' ' . $endTime);
    
    if ($endTimestamp <= $startTimestamp) {
        throw new Exception('End time must be after start time');
    }
    
    // Calculate duration in minutes
    $durationMinutes = ($endTimestamp - $startTimestamp) / 60;
    
    // Validate reasonable duration (max 24 hours)
    if ($durationMinutes > 1440) {
        throw new Exception('Activity duration cannot exceed 24 hours');
    }
    
    // Sanitize inputs
    $name = sanitizeInput($name);
    $description = sanitizeInput($description);
    
    $database = new Database();
    $conn = $database->getConnection();
    
    if (!$conn) {
        throw new Exception('Database connection failed');
    }
    
    $userId = getCurrentUserId();
    
    // Check for overlapping activities on the same date
    $overlapQuery = "
        SELECT id, name, start_time, end_time 
        FROM time_tracker_activities 
        WHERE user_id = ? AND activity_date = ? AND (
            (start_time <= ? AND end_time > ?) OR
            (start_time < ? AND end_time >= ?) OR
            (start_time >= ? AND end_time <= ?)
        )
    ";
    
    $overlapStmt = $conn->prepare($overlapQuery);
    $overlapStmt->execute([
        $userId, $activityDate, 
        $startTime, $startTime,
        $endTime, $endTime,
        $startTime, $endTime
    ]);
    $overlappingActivities = $overlapStmt->fetchAll();
    
    if (!empty($overlappingActivities)) {
        $conflictNames = array_map(function($activity) {
            return $activity['name'] . ' (' . $activity['start_time'] . '-' . $activity['end_time'] . ')';
        }, $overlappingActivities);
        
        throw new Exception('Time conflict with existing activities: ' . implode(', ', $conflictNames));
    }
    
    // Insert new activity
    $query = "
        INSERT INTO time_tracker_activities (
            user_id, name, start_time, end_time, activity_date, 
            category, description, created_at, updated_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
    ";
    
    $stmt = $conn->prepare($query);
    
    if ($stmt->execute([$userId, $name, $startTime, $endTime, $activityDate, $category, $description])) {
        $activityId = $conn->lastInsertId();
        
        // Get the created activity with calculated duration
        $getQuery = "
            SELECT 
                id, name, start_time, end_time, activity_date, category, 
                description, duration_minutes, created_at, updated_at,
                TIME_FORMAT(start_time, '%H:%i') as start_time_formatted,
                TIME_FORMAT(end_time, '%H:%i') as end_time_formatted
            FROM time_tracker_activities 
            WHERE id = ?
        ";
        
        $getStmt = $conn->prepare($getQuery);
        $getStmt->execute([$activityId]);
        $activity = $getStmt->fetch();
        
        $formattedActivity = [
            'id' => (int)$activity['id'],
            'name' => $activity['name'],
            'start_time' => $activity['start_time_formatted'],
            'end_time' => $activity['end_time_formatted'],
            'activity_date' => $activity['activity_date'],
            'category' => $activity['category'],
            'description' => $activity['description'],
            'duration_minutes' => (int)$activity['duration_minutes'],
            'duration_formatted' => formatDuration((int)$activity['duration_minutes']),
            'created_at' => $activity['created_at'],
            'updated_at' => $activity['updated_at']
        ];
        
        echo json_encode([
            'success' => true,
            'message' => 'Time tracker activity created successfully',
            'data' => $formattedActivity
        ]);
        
        logEvent('info', 'Time tracker activity created', [
            'user_id' => $userId,
            'activity_id' => $activityId,
            'name' => $name,
            'category' => $category,
            'duration_minutes' => $activity['duration_minutes'],
            'activity_date' => $activityDate
        ]);
    } else {
        throw new Exception('Failed to create time tracker activity');
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'error' => APP_ENV === 'development' ? $e->getMessage() : 'Bad request'
    ]);
    
    logEvent('error', 'Failed to create time tracker activity', [
        'user_id' => getCurrentUserId(),
        'error' => $e->getMessage(),
        'input' => $input ?? null
    ]);
}

/**
 * Format duration from minutes to human readable format
 */
function formatDuration($minutes) {
    if ($minutes < 60) {
        return $minutes . 'm';
    }
    
    $hours = floor($minutes / 60);
    $remainingMinutes = $minutes % 60;
    
    if ($remainingMinutes === 0) {
        return $hours . 'h';
    }
    
    return $hours . 'h ' . $remainingMinutes . 'm';
}
?>