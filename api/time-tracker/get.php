<?php
/**
 * Get Time Tracker Activities API Endpoint
 * Task Manager Hub - PHP + MySQL Version
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../../config/config.php';
require_once '../../config/database.php';
require_once '../../includes/auth.php';

// Only allow GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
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
    $database = new Database();
    $conn = $database->getConnection();
    
    if (!$conn) {
        throw new Exception('Database connection failed');
    }
    
    $userId = getCurrentUserId();
    
    // Get filter parameters
    $date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
    $startDate = isset($_GET['start_date']) ? $_GET['start_date'] : '';
    $endDate = isset($_GET['end_date']) ? $_GET['end_date'] : '';
    $category = isset($_GET['category']) ? $_GET['category'] : '';
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
    $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
    
    // Build query conditions
    $whereConditions = ['user_id = ?'];
    $params = [$userId];
    
    // Date filtering
    if (!empty($startDate) && !empty($endDate)) {
        $whereConditions[] = 'activity_date BETWEEN ? AND ?';
        $params[] = $startDate;
        $params[] = $endDate;
    } elseif (!empty($date)) {
        $whereConditions[] = 'activity_date = ?';
        $params[] = $date;
    }
    
    // Category filtering
    if (!empty($category)) {
        $whereConditions[] = 'category = ?';
        $params[] = $category;
    }
    
    $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
    
    // Get total count for pagination
    $countQuery = "SELECT COUNT(*) as total FROM time_tracker_activities $whereClause";
    $countStmt = $conn->prepare($countQuery);
    $countStmt->execute($params);
    $totalCount = $countStmt->fetch()['total'];
    
    // Get activities with pagination
    $query = "
        SELECT 
            id, name, start_time, end_time, activity_date, category, 
            description, duration_minutes, created_at, updated_at,
            TIME_FORMAT(start_time, '%H:%i') as start_time_formatted,
            TIME_FORMAT(end_time, '%H:%i') as end_time_formatted
        FROM time_tracker_activities 
        $whereClause 
        ORDER BY activity_date DESC, start_time ASC 
        LIMIT ? OFFSET ?
    ";
    
    $params[] = $limit;
    $params[] = $offset;
    
    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    $activities = $stmt->fetchAll();
    
    // Format the response
    $formattedActivities = array_map(function($activity) {
        return [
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
    }, $activities);
    
    // Get summary statistics
    $statsQuery = "
        SELECT 
            category,
            COUNT(*) as count,
            SUM(duration_minutes) as total_minutes,
            AVG(duration_minutes) as avg_minutes
        FROM time_tracker_activities 
        $whereClause 
        GROUP BY category
        ORDER BY total_minutes DESC
    ";
    
    $statsStmt = $conn->prepare($query === $statsQuery ? array_slice($params, 0, -2) : array_slice($params, 0, -2));
    $statsStmt->execute(array_slice($params, 0, -2)); // Remove limit and offset
    $categoryStats = $statsStmt->fetchAll();
    
    // Calculate total duration
    $totalQuery = "
        SELECT 
            COUNT(*) as total_activities,
            SUM(duration_minutes) as total_minutes,
            AVG(duration_minutes) as avg_minutes
        FROM time_tracker_activities 
        $whereClause
    ";
    
    $totalStmt = $conn->prepare($totalQuery);
    $totalStmt->execute(array_slice($params, 0, -2)); // Remove limit and offset
    $totals = $totalStmt->fetch();
    
    echo json_encode([
        'success' => true,
        'data' => $formattedActivities,
        'pagination' => [
            'total' => (int)$totalCount,
            'limit' => $limit,
            'offset' => $offset,
            'has_more' => ($offset + $limit) < $totalCount
        ],
        'statistics' => [
            'total_activities' => (int)$totals['total_activities'],
            'total_minutes' => (int)$totals['total_minutes'],
            'total_formatted' => formatDuration((int)$totals['total_minutes']),
            'average_minutes' => round($totals['avg_minutes'], 1),
            'average_formatted' => formatDuration(round($totals['avg_minutes'])),
            'by_category' => array_map(function($stat) {
                return [
                    'category' => $stat['category'],
                    'count' => (int)$stat['count'],
                    'total_minutes' => (int)$stat['total_minutes'],
                    'total_formatted' => formatDuration((int)$stat['total_minutes']),
                    'average_minutes' => round($stat['avg_minutes'], 1),
                    'average_formatted' => formatDuration(round($stat['avg_minutes']))
                ];
            }, $categoryStats)
        ],
        'filters' => [
            'date' => $date,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'category' => $category
        ]
    ]);
    
    logEvent('info', 'Time tracker activities retrieved', [
        'user_id' => $userId,
        'count' => count($formattedActivities),
        'date' => $date,
        'category' => $category
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to retrieve time tracking data',
        'error' => APP_ENV === 'development' ? $e->getMessage() : 'Internal server error'
    ]);
    
    logEvent('error', 'Failed to retrieve time tracker activities', [
        'user_id' => getCurrentUserId(),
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