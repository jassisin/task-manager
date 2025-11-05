<?php
/**
 * Update Time Tracker Activity API Endpoint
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
        throw new Exception('Valid activity ID is required');
    }
    
    $activityId = (int)$input['id'];
    $database = new Database();
    $conn = $database->getConnection();
    
    if (!$conn) {
        throw new Exception('Database connection failed');
    }
    
    $userId = getCurrentUserId();
    
    // Check if activity exists and belongs to user
    $checkStmt = $conn->prepare("
        SELECT id, name, start_time, end_time, activity_date, category, description 
        FROM time_tracker_activities 
        WHERE id = ? AND user_id = ?
    ");
    $checkStmt->execute([$activityId, $userId]);
    $existingActivity = $checkStmt->fetch();
    
    if (!$existingActivity) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Time tracker activity not found'
        ]);
        exit();
    }
    
    // Prepare update data
    $updateFields = [];
    $updateValues = [];
    $needsTimeValidation = false;
    
    // Collect update fields
    $newStartTime = $existingActivity['start_time'];
    $newEndTime = $existingActivity['end_time'];
    $newActivityDate = $existingActivity['activity_date'];
    
    // Update name if provided
    if (isset($input['name'])) {
        $name = trim($input['name']);
        if (empty($name)) {
            throw new Exception('Activity name cannot be empty');
        }
        if (strlen($name) > 200) {
            throw new Exception('Activity name too long (max 200 characters)');
        }
        $updateFields[] = 'name = ?';
        $updateValues[] = sanitizeInput($name);
    }
    
    // Update start_time if provided
    if (isset($input['start_time'])) {
        $startTime = trim($input['start_time']);
        if (!preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/', $startTime)) {
            throw new Exception('Invalid start time format (use HH:MM)');
        }
        $updateFields[] = 'start_time = ?';
        $updateValues[] = $startTime;
        $newStartTime = $startTime;
        $needsTimeValidation = true;
    }
    
    // Update end_time if provided
    if (isset($input['end_time'])) {
        $endTime = trim($input['end_time']);
        if (!preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/', $endTime)) {
            throw new Exception('Invalid end time format (use HH:MM)');
        }
        $updateFields[] = 'end_time = ?';
        $updateValues[] = $endTime;
        $newEndTime = $endTime;
        $needsTimeValidation = true;
    }
    
    // Update activity_date if provided
    if (isset($input['activity_date'])) {
        $activityDate = trim($input['activity_date']);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $activityDate)) {
            throw new Exception('Invalid date format (use YYYY-MM-DD)');
        }
        if (strtotime($activityDate) > strtotime('today')) {
            throw new Exception('Activity date cannot be in the future');
        }
        $updateFields[] = 'activity_date = ?';
        $updateValues[] = $activityDate;
        $newActivityDate = $activityDate;
        $needsTimeValidation = true;
    }
    
    // Update category if provided
    if (isset($input['category'])) {
        $category = trim($input['category']);
        $validCategories = ['meeting', 'coding', 'review', 'documentation', 'planning', 'learning', 'break', 'other'];
        if (!in_array($category, $validCategories)) {
            throw new Exception('Invalid category');
        }
        $updateFields[] = 'category = ?';
        $updateValues[] = $category;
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
    
    if (empty($updateFields)) {
        throw new Exception('No fields to update');
    }
    
    // Validate time logic if times were updated
    if ($needsTimeValidation) {
        $startTimestamp = strtotime($newActivityDate . ' ' . $newStartTime);
        $endTimestamp = strtotime($newActivityDate . ' ' . $newEndTime);
        
        if ($endTimestamp <= $startTimestamp) {
            throw new Exception('End time must be after start time');
        }
        
        $durationMinutes = ($endTimestamp - $startTimestamp) / 60;
        if ($durationMinutes > 1440) {
            throw new Exception('Activity duration cannot exceed 24 hours');
        }
        
        // Check for overlapping activities (excluding current activity)
        $overlapQuery = "
            SELECT id, name, start_time, end_time 
            FROM time_tracker_activities 
            WHERE user_id = ? AND activity_date = ? AND id != ? AND (
                (start_time <= ? AND end_time > ?) OR
                (start_time < ? AND end_time >= ?) OR
                (start_time >= ? AND end_time <= ?)
            )
        ";
        
        $overlapStmt = $conn->prepare($overlapQuery);
        $overlapStmt->execute([
            $userId, $newActivityDate, $activityId,
            $newStartTime, $newStartTime,
            $newEndTime, $newEndTime,
            $newStartTime, $newEndTime
        ]);
        $overlappingActivities = $overlapStmt->fetchAll();
        
        if (!empty($overlappingActivities)) {
            $conflictNames = array_map(function($activity) {
                return $activity['name'] . ' (' . $activity['start_time'] . '-' . $activity['end_time'] . ')';
            }, $overlappingActivities);
            
            throw new Exception('Time conflict with existing activities: ' . implode(', ', $conflictNames));
        }
    }
    
    // Add updated_at timestamp
    $updateFields[] = 'updated_at = NOW()';
    $updateValues[] = $activityId;
    $updateValues[] = $userId;
    
    // Build and execute update query
    $query = "
        UPDATE time_tracker_activities 
        SET " . implode(', ', $updateFields) . " 
        WHERE id = ? AND user_id = ?
    ";
    
    $stmt = $conn->prepare($query);
    
    if ($stmt->execute($updateValues)) {
        // Get the updated activity
        $getQuery = "
            SELECT 
                id, name, start_time, end_time, activity_date, category, 
                description, duration_minutes, created_at, updated_at,
                TIME_FORMAT(start_time, '%H:%i') as start_time_formatted,
                TIME_FORMAT(end_time, '%H:%i') as end_time_formatted
            FROM time_tracker_activities 
            WHERE id = ? AND user_id = ?
        ";
        
        $getStmt = $conn->prepare($getQuery);
        $getStmt->execute([$activityId, $userId]);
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
            'message' => 'Time tracker activity updated successfully',
            'data' => $formattedActivity
        ]);
        
        logEvent('info', 'Time tracker activity updated', [
            'user_id' => $userId,
            'activity_id' => $activityId,
            'updated_fields' => array_keys($input),
            'name' => $activity['name']
        ]);
    } else {
        throw new Exception('Failed to update time tracker activity');
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'error' => APP_ENV === 'development' ? $e->getMessage() : 'Bad request'
    ]);
    
    logEvent('error', 'Failed to update time tracker activity', [
        'user_id' => getCurrentUserId(),
        'activity_id' => $activityId ?? null,
        'error' => $e->getMessage()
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