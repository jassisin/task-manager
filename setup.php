<?php
/**
 * Database Setup and Test Page
 * Task Manager Hub - PHP + MySQL Version
 * 
 * This page helps set up and test the database connection
 */

require_once 'config/config.php';
require_once 'config/database.php';

// Initialize variables
$setupStatus = '';
$connectionTest = null;
$setupSteps = [];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['test_connection'])) {
        // Test database connection
        $database = new Database();
        $connectionTest = $database->testConnection();
    }
    
    if (isset($_POST['create_database'])) {
        // Create database (this would require root privileges)
        $setupSteps[] = "Database creation requires manual setup via phpMyAdmin or MySQL command line.";
        $setupSteps[] = "Please run the SQL script: database/schema.sql";
    }
}

// Auto-test connection on page load
if (!$connectionTest) {
    $database = new Database();
    $connectionTest = $database->testConnection();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Setup - <?php echo APP_NAME; ?></title>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@300;400;500&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Main Styles -->
    <link rel="stylesheet" href="styles.css">
    
    <style>
        .setup-container {
            max-width: 800px;
            margin: 2rem auto;
            padding: 2rem;
        }
        
        .setup-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 12px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .status-success {
            color: #28a745;
            background: rgba(40, 167, 69, 0.1);
            padding: 1rem;
            border-radius: 6px;
            border-left: 4px solid #28a745;
        }
        
        .status-error {
            color: #dc3545;
            background: rgba(220, 53, 69, 0.1);
            padding: 1rem;
            border-radius: 6px;
            border-left: 4px solid #dc3545;
        }
        
        .status-warning {
            color: #ffc107;
            background: rgba(255, 193, 7, 0.1);
            padding: 1rem;
            border-radius: 6px;
            border-left: 4px solid #ffc107;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin: 1rem 0;
        }
        
        .info-item {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 6px;
            border: 1px solid #e9ecef;
        }
        
        .info-label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 0.5rem;
        }
        
        .info-value {
            color: #72AEC8;
            font-family: 'Courier New', monospace;
        }
        
        .setup-steps {
            list-style: none;
            padding: 0;
        }
        
        .setup-steps li {
            padding: 0.5rem 0;
            border-bottom: 1px solid #e9ecef;
        }
        
        .setup-steps li:before {
            content: "▶ ";
            color: #72AEC8;
            font-weight: bold;
        }
        
        .code-block {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 6px;
            padding: 1rem;
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
            overflow-x: auto;
            margin: 1rem 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <header class="header">
            <div class="header-content">
                <h1 class="header-title">
                    <i class="fas fa-database"></i>
                    Database Setup
                </h1>
                <p class="header-subtitle">Task Manager Hub - PHP + MySQL Configuration</p>
            </div>
        </header>

        <div class="setup-container">
            <!-- Connection Status -->
            <div class="setup-card">
                <h2><i class="fas fa-plug"></i> Database Connection Status</h2>
                
                <?php if ($connectionTest): ?>
                    <?php if ($connectionTest['success']): ?>
                        <div class="status-success">
                            <h3><i class="fas fa-check-circle"></i> Connection Successful!</h3>
                            <p><?php echo htmlspecialchars($connectionTest['message']); ?></p>
                        </div>
                        
                        <div class="info-grid">
                            <div class="info-item">
                                <div class="info-label">MySQL Version</div>
                                <div class="info-value"><?php echo htmlspecialchars($connectionTest['mysql_version']); ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Database Name</div>
                                <div class="info-value"><?php echo htmlspecialchars($connectionTest['database_name']); ?></div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="status-error">
                            <h3><i class="fas fa-exclamation-circle"></i> Connection Failed!</h3>
                            <p><?php echo htmlspecialchars($connectionTest['message']); ?></p>
                        </div>
                        
                        <div class="status-warning">
                            <h4>Troubleshooting Steps:</h4>
                            <ol>
                                <li>Make sure XAMPP is running</li>
                                <li>Start Apache and MySQL services</li>
                                <li>Check if database 'task_manager_hub' exists</li>
                                <li>Verify database credentials in config/database.php</li>
                            </ol>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
                
                <form method="POST" style="margin-top: 1rem;">
                    <button type="submit" name="test_connection" class="action-btn">
                        <i class="fas fa-sync-alt"></i> Test Connection Again
                    </button>
                </form>
            </div>

            <!-- Setup Instructions -->
            <div class="setup-card">
                <h2><i class="fas fa-cogs"></i> Database Setup Instructions</h2>
                
                <h3>Step 1: Create Database</h3>
                <p>Run the following SQL script in phpMyAdmin or MySQL command line:</p>
                <div class="code-block">database/schema.sql</div>
                
                <h3>Step 2: XAMPP Configuration</h3>
                <ul class="setup-steps">
                    <li>Start XAMPP Control Panel</li>
                    <li>Start Apache and MySQL services</li>
                    <li>Open phpMyAdmin (http://localhost/phpmyadmin)</li>
                    <li>Import or run the schema.sql file</li>
                    <li>Verify all tables are created</li>
                </ul>
                
                <h3>Step 3: Configuration</h3>
                <p>Database settings are configured in:</p>
                <div class="code-block">config/database.php</div>
                
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Host</div>
                        <div class="info-value">localhost</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Port</div>
                        <div class="info-value">3306</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Database</div>
                        <div class="info-value">task_manager_hub</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Username</div>
                        <div class="info-value">root</div>
                    </div>
                </div>
            </div>

            <!-- Application Info -->
            <div class="setup-card">
                <h2><i class="fas fa-info-circle"></i> Application Information</h2>
                
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Application Name</div>
                        <div class="info-value"><?php echo APP_NAME; ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Version</div>
                        <div class="info-value"><?php echo APP_VERSION; ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Environment</div>
                        <div class="info-value"><?php echo APP_ENV; ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">PHP Version</div>
                        <div class="info-value"><?php echo PHP_VERSION; ?></div>
                    </div>
                </div>
            </div>

            <!-- Navigation -->
            <div class="setup-card">
                <h2><i class="fas fa-compass"></i> Next Steps</h2>
                
                <?php if ($connectionTest && $connectionTest['success']): ?>
                    <div class="status-success">
                        <p>✅ Database is ready! You can now proceed to:</p>
                        <div style="margin-top: 1rem;">
                            <a href="index.php" class="action-btn">
                                <i class="fas fa-home"></i> Go to Dashboard
                            </a>
                            <a href="register.php" class="action-btn" style="margin-left: 1rem;">
                                <i class="fas fa-user-plus"></i> Create Account
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="status-warning">
                        <p>⚠️ Please complete the database setup first.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>