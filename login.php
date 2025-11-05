<?php
/**
 * User Login Page
 * Task Manager Hub - PHP + MySQL Version
 */

require_once 'config/config.php';
require_once 'config/database.php';
require_once 'includes/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: index.php');
    exit();
}

$error = '';
$redirectUrl = $_GET['redirect'] ?? 'index.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitizeInput($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        try {
            $database = new Database();
            $conn = $database->getConnection();
            
            if ($conn) {
                // Get user from database
                $stmt = $conn->prepare("
                    SELECT id, username, email, password_hash, full_name, is_active, 
                           failed_login_attempts, locked_until
                    FROM users 
                    WHERE username = ? OR email = ?
                ");
                $stmt->execute([$username, $username]);
                $user = $stmt->fetch();
                
                if ($user) {
                    // Check if account is locked
                    if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
                        $lockTimeRemaining = ceil((strtotime($user['locked_until']) - time()) / 60);
                        $error = "Account is locked due to multiple failed login attempts. Try again in {$lockTimeRemaining} minutes.";
                    } elseif (!$user['is_active']) {
                        $error = 'Your account has been deactivated. Please contact support.';
                    } elseif (verifyPassword($password, $user['password_hash'])) {
                        // Successful login
                        
                        // Reset failed login attempts
                        $stmt = $conn->prepare("
                            UPDATE users 
                            SET failed_login_attempts = 0, locked_until = NULL 
                            WHERE id = ?
                        ");
                        $stmt->execute([$user['id']]);
                        
                        // Log the user in
                        loginUser($user);
                        
                        // Redirect to intended page
                        header('Location: ' . $redirectUrl);
                        exit();
                    } else {
                        // Invalid password - increment failed attempts
                        $failedAttempts = $user['failed_login_attempts'] + 1;
                        $lockedUntil = null;
                        
                        if ($failedAttempts >= MAX_LOGIN_ATTEMPTS) {
                            $lockedUntil = date('Y-m-d H:i:s', time() + LOCKOUT_DURATION);
                        }
                        
                        $stmt = $conn->prepare("
                            UPDATE users 
                            SET failed_login_attempts = ?, locked_until = ? 
                            WHERE id = ?
                        ");
                        $stmt->execute([$failedAttempts, $lockedUntil, $user['id']]);
                        
                        if ($lockedUntil) {
                            $error = 'Too many failed login attempts. Account locked for ' . (LOCKOUT_DURATION / 60) . ' minutes.';
                        } else {
                            $remainingAttempts = MAX_LOGIN_ATTEMPTS - $failedAttempts;
                            $error = "Invalid credentials. {$remainingAttempts} attempts remaining.";
                        }
                        
                        logEvent('warning', 'Failed login attempt', [
                            'username' => $username,
                            'ip' => $_SERVER['REMOTE_ADDR'],
                            'attempts' => $failedAttempts
                        ]);
                    }
                } else {
                    $error = 'Invalid username or password.';
                    logEvent('warning', 'Login attempt with non-existent username', [
                        'username' => $username,
                        'ip' => $_SERVER['REMOTE_ADDR']
                    ]);
                }
            } else {
                $error = 'Database connection failed. Please try again later.';
            }
        } catch (Exception $e) {
            $error = 'An error occurred during login. Please try again.';
            logEvent('error', 'Login error', ['username' => $username, 'error' => $e->getMessage()]);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo APP_NAME; ?></title>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@300;400;500&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Main Styles -->
    <link rel="stylesheet" href="styles.css">
    
    <style>
        .auth-container {
            max-width: 450px;
            margin: 4rem auto;
            padding: 2rem;
        }
        
        .auth-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 12px;
            padding: 3rem 2rem;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            text-align: center;
        }
        
        .auth-title {
            color: #212529;
            margin-bottom: 0.5rem;
            font-size: 2rem;
        }
        
        .auth-subtitle {
            color: #717171;
            margin-bottom: 2rem;
        }
        
        .auth-form {
            text-align: left;
        }
        
        .alert {
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 6px;
            font-size: 0.9rem;
        }
        
        .alert-error {
            background: rgba(220, 53, 69, 0.1);
            color: #dc3545;
            border: 1px solid rgba(220, 53, 69, 0.3);
        }
        
        .remember-me {
            display: flex;
            align-items: center;
            margin: 1rem 0;
        }
        
        .remember-me input {
            width: auto;
            margin-right: 0.5rem;
        }
        
        .auth-links {
            text-align: center;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #e9ecef;
        }
        
        .auth-links a {
            color: #72AEC8;
            text-decoration: none;
        }
        
        .auth-links a:hover {
            text-decoration: underline;
        }
        
        .demo-info {
            background: rgba(114, 174, 200, 0.1);
            border: 1px solid rgba(114, 174, 200, 0.3);
            border-radius: 6px;
            padding: 1rem;
            margin-bottom: 2rem;
        }
        
        .demo-info h4 {
            color: #72AEC8;
            margin-bottom: 0.5rem;
        }
        
        .demo-info p {
            color: #495057;
            font-size: 0.9rem;
            margin: 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="auth-container">
            <div class="auth-card">
                <h1 class="auth-title">
                    <i class="fas fa-sign-in-alt"></i>
                    Welcome Back
                </h1>
                <p class="auth-subtitle">Sign in to <?php echo APP_NAME; ?></p>
                
                <?php if (APP_ENV === 'development'): ?>
                    <div class="demo-info">
                        <h4><i class="fas fa-info-circle"></i> Demo Account</h4>
                        <p><strong>Username:</strong> testuser<br>
                        <strong>Password:</strong> TestUser123!</p>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" class="auth-form">
                    <div class="form-group">
                        <label for="username">Username or Email</label>
                        <input type="text" 
                               id="username" 
                               name="username" 
                               value="<?php echo htmlspecialchars($username ?? ''); ?>"
                               required 
                               autocomplete="username">
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" 
                               id="password" 
                               name="password" 
                               required 
                               autocomplete="current-password">
                    </div>
                    
                    <div class="remember-me">
                        <input type="checkbox" id="remember" name="remember" value="1">
                        <label for="remember">Remember me</label>
                    </div>
                    
                    <button type="submit" class="action-btn" style="width: 100%; margin-top: 1rem;">
                        <i class="fas fa-sign-in-alt"></i>
                        Sign In
                    </button>
                </form>
                
                <div class="auth-links">
                    <p>Don't have an account? <a href="register.php">Create one here</a></p>
                    <p><a href="setup.php">Database Setup</a> | <a href="index.php">← Back to Home</a></p>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Auto-focus on username field
        document.getElementById('username').focus();
        
        // Handle remember me (extend session)
        document.getElementById('remember').addEventListener('change', function() {
            // This would typically extend the session cookie lifetime
            // Implementation depends on your session management strategy
        });
    </script>
</body>
</html>