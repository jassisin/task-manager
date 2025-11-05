<?php
/**
 * Delete Quick Access Link API Endpoint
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
    // Get link ID from URL parameter or JSON input
    $linkId = null;
    
    if (isset($_GET['id']) && is_numeric($_GET['id'])) {
        $linkId = (int)$_GET['id'];
    } else {
        // Try to get from JSON input
        $input = json_decode(file_get_contents('php://input'), true);
        if ($input && isset($input['id']) && is_numeric($input['id'])) {
            $linkId = (int)$input['id'];
        }
    }
    
    if (!$linkId) {
        throw new Exception('Valid link ID is required');
    }
    
    $database = new Database();
    $conn = $database->getConnection();
    
    if (!$conn) {
        throw new Exception('Database connection failed');
    }
    
    $userId = getCurrentUserId();
    
    // Check if link exists and belongs to user
    $checkStmt = $conn->prepare("
        SELECT id, title, category
        FROM quick_access_links 
        WHERE id = ? AND user_id = ?
    ");
    $checkStmt->execute([$linkId, $userId]);
    $existingLink = $checkStmt->fetch();
    
    if (!$existingLink) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Quick access link not found'
        ]);
        exit();
    }
    
    // Store link info for logging before deletion
    $linkTitle = $existingLink['title'];
    $linkCategory = $existingLink['category'];
    
    // Delete the link
    $deleteStmt = $conn->prepare("DELETE FROM quick_access_links WHERE id = ? AND user_id = ?");
    
    if ($deleteStmt->execute([$linkId, $userId])) {
        // Check if any rows were affected
        if ($deleteStmt->rowCount() > 0) {
            echo json_encode([
                'success' => true,
                'message' => 'Quick access link deleted successfully',
                'data' => [
                    'deleted_id' => $linkId,
                    'title' => $linkTitle
                ]
            ]);
            
            logEvent('info', 'Quick access link deleted', [
                'user_id' => $userId,
                'link_id' => $linkId,
                'title' => $linkTitle,
                'category' => $linkCategory
            ]);
        } else {
            throw new Exception('No link was deleted - link may not exist or access denied');
        }
    } else {
        throw new Exception('Failed to delete quick access link');
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'error' => APP_ENV === 'development' ? $e->getMessage() : 'Bad request'
    ]);
    
    logEvent('error', 'Failed to delete quick access link', [
        'user_id' => getCurrentUserId(),
        'link_id' => $linkId ?? null,
        'error' => $e->getMessage()
    ]);
}
?>