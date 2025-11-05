<?php
/**
 * Export Notes API Endpoint
 * Task Manager Hub - PHP + MySQL Version
 */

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
    $format = isset($_GET['format']) ? $_GET['format'] : 'json';
    
    // Get all notes for the user
    $query = "
        SELECT 
            id, title, content, category, 
            created_at, updated_at,
            CHAR_LENGTH(content) as character_count
        FROM notes 
        WHERE user_id = ? 
        ORDER BY updated_at DESC
    ";
    
    $stmt = $conn->prepare($query);
    $stmt->execute([$userId]);
    $notes = $stmt->fetchAll();
    
    if (empty($notes)) {
        throw new Exception('No notes to export');
    }
    
    $timestamp = date('Y-m-d_H-i-s');
    $userEmail = getCurrentUserEmail();
    $username = explode('@', $userEmail)[0];
    
    if ($format === 'txt') {
        // Export as formatted text file
        header('Content-Type: text/plain');
        header('Content-Disposition: attachment; filename="notes-export-' . $username . '-' . $timestamp . '.txt"');
        
        echo "NOTES EXPORT\n";
        echo "============\n";
        echo "User: " . $userEmail . "\n";
        echo "Export Date: " . date('Y-m-d H:i:s') . "\n";
        echo "Total Notes: " . count($notes) . "\n";
        echo str_repeat('=', 50) . "\n\n";
        
        foreach ($notes as $note) {
            echo "TITLE: " . $note['title'] . "\n";
            echo "CATEGORY: " . ($note['category'] ?: 'Uncategorized') . "\n";
            echo "CREATED: " . date('Y-m-d H:i:s', strtotime($note['created_at'])) . "\n";
            echo "UPDATED: " . date('Y-m-d H:i:s', strtotime($note['updated_at'])) . "\n";
            echo "CHARACTERS: " . $note['character_count'] . "\n\n";
            echo "CONTENT:\n";
            echo $note['content'] . "\n\n";
            echo str_repeat('-', 50) . "\n\n";
        }
        
        logEvent('info', 'Notes exported as TXT', [
            'user_id' => $userId,
            'count' => count($notes),
            'format' => 'txt'
        ]);
        
    } elseif ($format === 'csv') {
        // Export as CSV file
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="notes-export-' . $username . '-' . $timestamp . '.csv"');
        
        $output = fopen('php://output', 'w');
        
        // Write CSV header
        fputcsv($output, [
            'ID', 'Title', 'Category', 'Content', 'Character Count', 
            'Created Date', 'Updated Date'
        ]);
        
        // Write data rows
        foreach ($notes as $note) {
            fputcsv($output, [
                $note['id'],
                $note['title'],
                $note['category'] ?: 'Uncategorized',
                $note['content'],
                $note['character_count'],
                $note['created_at'],
                $note['updated_at']
            ]);
        }
        
        fclose($output);
        
        logEvent('info', 'Notes exported as CSV', [
            'user_id' => $userId,
            'count' => count($notes),
            'format' => 'csv'
        ]);
        
    } else {
        // Export as JSON (default)
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="notes-backup-' . $username . '-' . $timestamp . '.json"');
        
        $exportData = [
            'export_info' => [
                'user_email' => $userEmail,
                'export_date' => date('Y-m-d H:i:s'),
                'total_notes' => count($notes),
                'format_version' => '1.0'
            ],
            'notes' => array_map(function($note) {
                return [
                    'id' => (int)$note['id'],
                    'title' => $note['title'],
                    'content' => $note['content'],
                    'category' => $note['category'],
                    'character_count' => (int)$note['character_count'],
                    'created_at' => $note['created_at'],
                    'updated_at' => $note['updated_at']
                ];
            }, $notes)
        ];
        
        echo json_encode($exportData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
        logEvent('info', 'Notes exported as JSON', [
            'user_id' => $userId,
            'count' => count($notes),
            'format' => 'json'
        ]);
    }
    
} catch (Exception $e) {
    if ($format === 'json') {
        header('Content-Type: application/json');
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage(),
            'error' => APP_ENV === 'development' ? $e->getMessage() : 'Export failed'
        ]);
    } else {
        http_response_code(400);
        echo "Export Error: " . $e->getMessage();
    }
    
    logEvent('error', 'Failed to export notes', [
        'user_id' => getCurrentUserId(),
        'format' => $format,
        'error' => $e->getMessage()
    ]);
}
?>