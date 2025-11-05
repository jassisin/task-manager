<?php
/**
 * Time Tracker Reports API Endpoint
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
    $reportType = isset($_GET['type']) ? $_GET['type'] : 'daily';
    $startDate = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-7 days'));
    $endDate = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
    
    // Validate date range
    if (strtotime($startDate) > strtotime($endDate)) {
        throw new Exception('Start date cannot be after end date');
    }
    
    $reports = [];
    
    switch ($reportType) {
        case 'daily':
            $reports = generateDailyReport($conn, $userId, $startDate, $endDate);
            break;
        case 'weekly':
            $reports = generateWeeklyReport($conn, $userId, $startDate, $endDate);
            break;
        case 'monthly':
            $reports = generateMonthlyReport($conn, $userId, $startDate, $endDate);
            break;
        case 'category':
            $reports = generateCategoryReport($conn, $userId, $startDate, $endDate);
            break;
        case 'productivity':
            $reports = generateProductivityReport($conn, $userId, $startDate, $endDate);
            break;
        default:
            throw new Exception('Invalid report type');
    }
    
    echo json_encode([
        'success' => true,
        'data' => $reports,
        'meta' => [
            'report_type' => $reportType,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'generated_at' => date('Y-m-d H:i:s')
        ]
    ]);
    
    logEvent('info', 'Time tracker report generated', [
        'user_id' => $userId,
        'report_type' => $reportType,
        'start_date' => $startDate,
        'end_date' => $endDate
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'error' => APP_ENV === 'development' ? $e->getMessage() : 'Bad request'
    ]);
    
    logEvent('error', 'Failed to generate time tracker report', [
        'user_id' => getCurrentUserId(),
        'report_type' => $reportType ?? null,
        'error' => $e->getMessage()
    ]);
}

/**
 * Generate daily report
 */
function generateDailyReport($conn, $userId, $startDate, $endDate) {
    $query = "
        SELECT 
            activity_date,
            COUNT(*) as activity_count,
            SUM(duration_minutes) as total_minutes,
            AVG(duration_minutes) as avg_minutes,
            MIN(start_time) as earliest_start,
            MAX(end_time) as latest_end
        FROM time_tracker_activities 
        WHERE user_id = ? AND activity_date BETWEEN ? AND ?
        GROUP BY activity_date
        ORDER BY activity_date ASC
    ";
    
    $stmt = $conn->prepare($query);
    $stmt->execute([$userId, $startDate, $endDate]);
    $dailyData = $stmt->fetchAll();
    
    return array_map(function($day) {
        return [
            'date' => $day['activity_date'],
            'activity_count' => (int)$day['activity_count'],
            'total_minutes' => (int)$day['total_minutes'],
            'total_formatted' => formatDuration((int)$day['total_minutes']),
            'average_minutes' => round($day['avg_minutes'], 1),
            'average_formatted' => formatDuration(round($day['avg_minutes'])),
            'earliest_start' => $day['earliest_start'],
            'latest_end' => $day['latest_end'],
            'work_span' => calculateWorkSpan($day['earliest_start'], $day['latest_end'])
        ];
    }, $dailyData);
}

/**
 * Generate weekly report
 */
function generateWeeklyReport($conn, $userId, $startDate, $endDate) {
    $query = "
        SELECT 
            YEARWEEK(activity_date, 1) as week_key,
            MIN(activity_date) as week_start,
            MAX(activity_date) as week_end,
            COUNT(*) as activity_count,
            SUM(duration_minutes) as total_minutes,
            AVG(duration_minutes) as avg_minutes
        FROM time_tracker_activities 
        WHERE user_id = ? AND activity_date BETWEEN ? AND ?
        GROUP BY YEARWEEK(activity_date, 1)
        ORDER BY week_key ASC
    ";
    
    $stmt = $conn->prepare($query);
    $stmt->execute([$userId, $startDate, $endDate]);
    $weeklyData = $stmt->fetchAll();
    
    return array_map(function($week) {
        return [
            'week_start' => $week['week_start'],
            'week_end' => $week['week_end'],
            'activity_count' => (int)$week['activity_count'],
            'total_minutes' => (int)$week['total_minutes'],
            'total_formatted' => formatDuration((int)$week['total_minutes']),
            'average_minutes' => round($week['avg_minutes'], 1),
            'average_formatted' => formatDuration(round($week['avg_minutes'])),
            'daily_average' => round($week['total_minutes'] / 7, 1),
            'daily_average_formatted' => formatDuration(round($week['total_minutes'] / 7))
        ];
    }, $weeklyData);
}

/**
 * Generate monthly report
 */
function generateMonthlyReport($conn, $userId, $startDate, $endDate) {
    $query = "
        SELECT 
            DATE_FORMAT(activity_date, '%Y-%m') as month_key,
            MIN(activity_date) as month_start,
            MAX(activity_date) as month_end,
            COUNT(*) as activity_count,
            SUM(duration_minutes) as total_minutes,
            AVG(duration_minutes) as avg_minutes,
            COUNT(DISTINCT activity_date) as active_days
        FROM time_tracker_activities 
        WHERE user_id = ? AND activity_date BETWEEN ? AND ?
        GROUP BY DATE_FORMAT(activity_date, '%Y-%m')
        ORDER BY month_key ASC
    ";
    
    $stmt = $conn->prepare($query);
    $stmt->execute([$userId, $startDate, $endDate]);
    $monthlyData = $stmt->fetchAll();
    
    return array_map(function($month) {
        return [
            'month' => $month['month_key'],
            'month_start' => $month['month_start'],
            'month_end' => $month['month_end'],
            'activity_count' => (int)$month['activity_count'],
            'total_minutes' => (int)$month['total_minutes'],
            'total_formatted' => formatDuration((int)$month['total_minutes']),
            'average_minutes' => round($month['avg_minutes'], 1),
            'average_formatted' => formatDuration(round($month['avg_minutes'])),
            'active_days' => (int)$month['active_days'],
            'daily_average' => round($month['total_minutes'] / $month['active_days'], 1),
            'daily_average_formatted' => formatDuration(round($month['total_minutes'] / $month['active_days']))
        ];
    }, $monthlyData);
}

/**
 * Generate category report
 */
function generateCategoryReport($conn, $userId, $startDate, $endDate) {
    $query = "
        SELECT 
            category,
            COUNT(*) as activity_count,
            SUM(duration_minutes) as total_minutes,
            AVG(duration_minutes) as avg_minutes,
            MIN(duration_minutes) as min_minutes,
            MAX(duration_minutes) as max_minutes
        FROM time_tracker_activities 
        WHERE user_id = ? AND activity_date BETWEEN ? AND ?
        GROUP BY category
        ORDER BY total_minutes DESC
    ";
    
    $stmt = $conn->prepare($query);
    $stmt->execute([$userId, $startDate, $endDate]);
    $categoryData = $stmt->fetchAll();
    
    // Calculate total for percentages
    $totalMinutes = array_sum(array_column($categoryData, 'total_minutes'));
    
    return array_map(function($category) use ($totalMinutes) {
        return [
            'category' => $category['category'],
            'activity_count' => (int)$category['activity_count'],
            'total_minutes' => (int)$category['total_minutes'],
            'total_formatted' => formatDuration((int)$category['total_minutes']),
            'average_minutes' => round($category['avg_minutes'], 1),
            'average_formatted' => formatDuration(round($category['avg_minutes'])),
            'min_minutes' => (int)$category['min_minutes'],
            'min_formatted' => formatDuration((int)$category['min_minutes']),
            'max_minutes' => (int)$category['max_minutes'],
            'max_formatted' => formatDuration((int)$category['max_minutes']),
            'percentage' => $totalMinutes > 0 ? round(($category['total_minutes'] / $totalMinutes) * 100, 1) : 0
        ];
    }, $categoryData);
}

/**
 * Generate productivity report
 */
function generateProductivityReport($conn, $userId, $startDate, $endDate) {
    // Get productive vs non-productive categories
    $productiveCategories = ['coding', 'review', 'documentation', 'planning', 'learning', 'meeting'];
    $productiveCategoriesStr = "'" . implode("','", $productiveCategories) . "'";
    
    $query = "
        SELECT 
            activity_date,
            SUM(CASE WHEN category IN ($productiveCategoriesStr) THEN duration_minutes ELSE 0 END) as productive_minutes,
            SUM(CASE WHEN category NOT IN ($productiveCategoriesStr) THEN duration_minutes ELSE 0 END) as non_productive_minutes,
            SUM(duration_minutes) as total_minutes,
            COUNT(*) as total_activities
        FROM time_tracker_activities 
        WHERE user_id = ? AND activity_date BETWEEN ? AND ?
        GROUP BY activity_date
        ORDER BY activity_date ASC
    ";
    
    $stmt = $conn->prepare($query);
    $stmt->execute([$userId, $startDate, $endDate]);
    $productivityData = $stmt->fetchAll();
    
    return array_map(function($day) {
        $productiveMinutes = (int)$day['productive_minutes'];
        $nonProductiveMinutes = (int)$day['non_productive_minutes'];
        $totalMinutes = (int)$day['total_minutes'];
        
        return [
            'date' => $day['activity_date'],
            'productive_minutes' => $productiveMinutes,
            'productive_formatted' => formatDuration($productiveMinutes),
            'non_productive_minutes' => $nonProductiveMinutes,
            'non_productive_formatted' => formatDuration($nonProductiveMinutes),
            'total_minutes' => $totalMinutes,
            'total_formatted' => formatDuration($totalMinutes),
            'productivity_percentage' => $totalMinutes > 0 ? round(($productiveMinutes / $totalMinutes) * 100, 1) : 0,
            'total_activities' => (int)$day['total_activities']
        ];
    }, $productivityData);
}

/**
 * Calculate work span (time from earliest start to latest end)
 */
function calculateWorkSpan($startTime, $endTime) {
    $start = strtotime($startTime);
    $end = strtotime($endTime);
    $spanMinutes = ($end - $start) / 60;
    return formatDuration($spanMinutes);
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