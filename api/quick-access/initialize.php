<?php
/**
 * Initialize Default Quick Access Links API Endpoint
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
    $database = new Database();
    $conn = $database->getConnection();
    
    if (!$conn) {
        throw new Exception('Database connection failed');
    }
    
    $userId = getCurrentUserId();
    
    // Check if user already has links
    $checkQuery = "SELECT COUNT(*) as count FROM quick_access_links WHERE user_id = ?";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->execute([$userId]);
    $existingCount = $checkStmt->fetch()['count'];
    
    if ($existingCount > 0) {
        echo json_encode([
            'success' => true,
            'message' => 'User already has quick access links',
            'existing_count' => (int)$existingCount
        ]);
        exit();
    }
    
    // Default links array based on the project documentation
    $defaultLinks = [
        [
            'title' => 'Task Manager',
            'description' => 'Manage your personal tasks with priorities and reminders',
            'category' => 'productivity',
            'icon' => 'fas fa-tasks',
            'urls' => [['name' => 'Personal Tasks', 'url' => 'todos.php']],
            'display_order' => 1
        ],
        [
            'title' => 'Team Tasks',
            'description' => 'Collaborate on team tasks and track assignments',
            'category' => 'productivity',
            'icon' => 'fas fa-users',
            'urls' => [['name' => 'Team Dashboard', 'url' => 'team-tasks.php']],
            'display_order' => 2
        ],
        [
            'title' => 'Dev Environment',
            'description' => 'Development environment for Newfiwholesale applications',
            'category' => 'development',
            'icon' => 'fas fa-code',
            'urls' => [
                ['name' => 'Main App', 'url' => 'https://dev.newfiwholesale.com'],
                ['name' => 'Admin Portal', 'url' => 'https://dev.admin.newfiwholesale.com'],
                ['name' => 'API Docs', 'url' => 'https://dev.api.newfiwholesale.com/swagger']
            ],
            'display_order' => 3
        ],
        [
            'title' => 'QA Environment',
            'description' => 'Quality assurance testing environment',
            'category' => 'development',
            'icon' => 'fas fa-bug',
            'urls' => [
                ['name' => 'QA App', 'url' => 'https://qa.newfiwholesale.com'],
                ['name' => 'QA Admin', 'url' => 'https://qa.admin.newfiwholesale.com'],
                ['name' => 'Test Reports', 'url' => 'https://qa.reports.newfiwholesale.com']
            ],
            'display_order' => 4
        ],
        [
            'title' => 'UAT Environment',
            'description' => 'User acceptance testing environment',
            'category' => 'development',
            'icon' => 'fas fa-user-check',
            'urls' => [
                ['name' => 'UAT App', 'url' => 'https://uat.newfiwholesale.com'],
                ['name' => 'UAT Admin', 'url' => 'https://uat.admin.newfiwholesale.com'],
                ['name' => 'UAT Database', 'url' => 'https://uat.db.newfiwholesale.com']
            ],
            'display_order' => 5
        ],
        [
            'title' => 'Prod Environment',
            'description' => 'Production environment monitoring and access',
            'category' => 'cloud',
            'icon' => 'fas fa-server',
            'urls' => [
                ['name' => 'Production App', 'url' => 'https://newfiwholesale.com'],
                ['name' => 'Admin Portal', 'url' => 'https://admin.newfiwholesale.com'],
                ['name' => 'Monitoring', 'url' => 'https://monitoring.newfiwholesale.com']
            ],
            'display_order' => 6
        ],
        [
            'title' => 'UI/UX',
            'description' => 'Design system and UI/UX resources',
            'category' => 'development',
            'icon' => 'fas fa-paint-brush',
            'urls' => [
                ['name' => 'Design System', 'url' => 'https://design.newfiwholesale.com'],
                ['name' => 'Figma Workspace', 'url' => 'https://figma.com/newfiwholesale'],
                ['name' => 'Component Library', 'url' => 'https://storybook.newfiwholesale.com']
            ],
            'display_order' => 7
        ],
        [
            'title' => 'Localhost',
            'description' => 'Local development servers and services',
            'category' => 'development',
            'icon' => 'fas fa-home',
            'urls' => [
                ['name' => 'Local App', 'url' => 'http://localhost:9000'],
                ['name' => 'Eureka Server', 'url' => 'http://localhost:8761']
            ],
            'display_order' => 8
        ],
        [
            'title' => 'Other Tasks',
            'description' => 'External task management and communication tools',
            'category' => 'productivity',
            'icon' => 'fas fa-clipboard-list',
            'urls' => [
                ['name' => 'Jira Board', 'url' => 'https://company.atlassian.net'],
                ['name' => 'ServiceNow', 'url' => 'https://company.service-now.com'],
                ['name' => 'Tavant Mail', 'url' => 'https://mail.tavant.com']
            ],
            'display_order' => 9
        ],
        [
            'title' => 'AI Tools',
            'description' => 'Artificial intelligence and productivity assistants',
            'category' => 'productivity',
            'icon' => 'fas fa-robot',
            'urls' => [
                ['name' => 'ChatGPT', 'url' => 'https://chat.openai.com'],
                ['name' => 'Claude', 'url' => 'https://claude.ai'],
                ['name' => 'Gemini', 'url' => 'https://gemini.google.com'],
                ['name' => 'GitHub Copilot', 'url' => 'https://github.com/features/copilot'],
                ['name' => 'Perplexity', 'url' => 'https://perplexity.ai']
            ],
            'display_order' => 10
        ],
        [
            'title' => 'Meetings',
            'description' => 'Video conferencing and meeting platforms',
            'category' => 'communication',
            'icon' => 'fas fa-video',
            'urls' => [
                ['name' => 'Webex', 'url' => 'https://webex.com'],
                ['name' => 'Teams', 'url' => 'https://teams.microsoft.com'],
                ['name' => 'Google Meet', 'url' => 'https://meet.google.com']
            ],
            'display_order' => 11
        ],
        [
            'title' => 'Git Repositories',
            'description' => 'Source code repositories and version control',
            'category' => 'development',
            'icon' => 'fab fa-git-alt',
            'urls' => [
                ['name' => 'GitLab', 'url' => 'https://gitlab.com'],
                ['name' => 'GitHub', 'url' => 'https://github.com']
            ],
            'display_order' => 12
        ],
        [
            'title' => 'Self Learning',
            'description' => 'Online learning platforms and educational resources',
            'category' => 'education',
            'icon' => 'fas fa-graduation-cap',
            'urls' => [
                ['name' => 'Udemy', 'url' => 'https://udemy.com'],
                ['name' => 'Medium', 'url' => 'https://medium.com']
            ],
            'display_order' => 13
        ],
        [
            'title' => 'Time Tracker',
            'description' => 'Track daily activities and generate time reports',
            'category' => 'productivity',
            'icon' => 'fas fa-clock',
            'urls' => [['name' => 'Time Tracker', 'url' => 'time-tracker.php']],
            'display_order' => 14
        ],
        [
            'title' => 'Notes',
            'description' => 'Create and manage personal notes with CRUD operations',
            'category' => 'productivity',
            'icon' => 'fas fa-sticky-note',
            'urls' => [['name' => 'Notes Manager', 'url' => 'notes.php']],
            'display_order' => 15
        ],
        [
            'title' => 'MLM',
            'description' => 'Meridian Link Mortgage application environments',
            'category' => 'development',
            'icon' => 'fas fa-building',
            'urls' => [
                ['name' => 'Secure Environment', 'url' => 'https://secure.meridianlink.com'],
                ['name' => 'Beta Environment', 'url' => 'https://beta.meridianlink.com']
            ],
            'display_order' => 16
        ],
        [
            'title' => 'Quick Access Manager',
            'description' => 'Manage and customize your quick access links',
            'category' => 'productivity',
            'icon' => 'fas fa-cogs',
            'urls' => [['name' => 'Manage Links', 'url' => 'quick-access.php']],
            'display_order' => 17
        ]
    ];
    
    // Insert default links for the user
    $insertQuery = "
        INSERT INTO quick_access_links (
            user_id, title, description, category, icon, urls, 
            display_order, is_active, created_at, updated_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, 1, NOW(), NOW())
    ";
    
    $insertStmt = $conn->prepare($insertQuery);
    $insertedCount = 0;
    
    foreach ($defaultLinks as $link) {
        $urlsJson = json_encode($link['urls']);
        
        if ($insertStmt->execute([
            $userId,
            $link['title'],
            $link['description'],
            $link['category'],
            $link['icon'],
            $urlsJson,
            $link['display_order']
        ])) {
            $insertedCount++;
        }
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Default quick access links initialized successfully',
        'inserted_count' => $insertedCount,
        'total_default_links' => count($defaultLinks)
    ]);
    
    logEvent('info', 'Default quick access links initialized', [
        'user_id' => $userId,
        'inserted_count' => $insertedCount,
        'total_links' => count($defaultLinks)
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to initialize default links',
        'error' => APP_ENV === 'development' ? $e->getMessage() : 'Internal server error'
    ]);
    
    logEvent('error', 'Failed to initialize default quick access links', [
        'user_id' => getCurrentUserId(),
        'error' => $e->getMessage()
    ]);
}
?>