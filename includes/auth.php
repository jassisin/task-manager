<?php
/**
 * Authentication Helper Functions
 * Task Manager Hub - PHP + MySQL Version
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

/**
 * Start secure session
 */
function startSession() {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
        
        // Regenerate session ID periodically for security
        if (!isset($_SESSION['last_regeneration'])) {
            $_SESSION['last_regeneration'] = time();
        } elseif (time() - $_SESSION['last_regeneration'] > 300) { // 5 minutes
            session_regenerate_id(true);
            $_SESSION['last_regeneration'] = time();
        }
    }
}

/**
 * Check if user is logged in
 * @return bool True if logged in, false otherwise
 */
function isLoggedIn() {
    startSession();
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

/**
 * Get current user ID
 * @return int|null User ID or null if not logged in
 */
function getCurrentUserId() {
    startSession();
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

/**
 * Get current user info
 * @return array|null User info or null if not logged in
 */
function getCurrentUser() {
    startSession();
    if (!isLoggedIn()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'email' => $_SESSION['email'] ?? '',
        'full_name' => $_SESSION['full_name'] ?? ''
    ];
}

/**
 * Login user
 * @param array $user User data from database
 */
function loginUser($user) {
    startSession();
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['login_time'] = time();
    
    // Update last login in database
    updateLastLogin($user['id']);
    
    logEvent('info', 'User logged in', ['user_id' => $user['id'], 'username' => $user['username']]);
}

/**
 * Logout user
 */
function logoutUser() {
    startSession();
    
    $userId = getCurrentUserId();
    $username = $_SESSION['username'] ?? 'unknown';
    
    // Clear session data
    $_SESSION = [];
    
    // Destroy session cookie
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    // Destroy session
    session_destroy();
    
    logEvent('info', 'User logged out', ['user_id' => $userId, 'username' => $username]);
}

/**
 * Require login (redirect if not logged in)
 * @param string $redirectUrl URL to redirect to after login
 */
function requireLogin($redirectUrl = null) {
    if (!isLoggedIn()) {
        $redirect = $redirectUrl ?? $_SERVER['REQUEST_URI'];
        header('Location: login.php?redirect=' . urlencode($redirect));
        exit();
    }
}

/**
 * Hash password
 * @param string $password Plain text password
 * @return string Hashed password
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Verify password
 * @param string $password Plain text password
 * @param string $hash Hashed password from database
 * @return bool True if password matches, false otherwise
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Validate password strength
 * @param string $password Password to validate
 * @return array Validation result with success and message
 */
function validatePassword($password) {
    if (strlen($password) < PASSWORD_MIN_LENGTH) {
        return [
            'success' => false,
            'message' => 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long'
        ];
    }
    
    if (!preg_match('/[A-Z]/', $password)) {
        return [
            'success' => false,
            'message' => 'Password must contain at least one uppercase letter'
        ];
    }
    
    if (!preg_match('/[a-z]/', $password)) {
        return [
            'success' => false,
            'message' => 'Password must contain at least one lowercase letter'
        ];
    }
    
    if (!preg_match('/[0-9]/', $password)) {
        return [
            'success' => false,
            'message' => 'Password must contain at least one number'
        ];
    }
    
    return [
        'success' => true,
        'message' => 'Password is valid'
    ];
}

/**
 * Update last login timestamp
 * @param int $userId User ID
 */
function updateLastLogin($userId) {
    try {
        $database = new Database();
        $conn = $database->getConnection();
        
        if ($conn) {
            $stmt = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
            $stmt->execute([$userId]);
        }
    } catch (Exception $e) {
        logEvent('error', 'Failed to update last login', ['user_id' => $userId, 'error' => $e->getMessage()]);
    }
}

/**
 * Check if username exists
 * @param string $username Username to check
 * @param int $excludeUserId User ID to exclude from check (for updates)
 * @return bool True if username exists, false otherwise
 */
function usernameExists($username, $excludeUserId = null) {
    try {
        $database = new Database();
        $conn = $database->getConnection();
        
        if (!$conn) {
            return false;
        }
        
        $sql = "SELECT id FROM users WHERE username = ?";
        $params = [$username];
        
        if ($excludeUserId) {
            $sql .= " AND id != ?";
            $params[] = $excludeUserId;
        }
        
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->rowCount() > 0;
        
    } catch (Exception $e) {
        logEvent('error', 'Error checking username existence', ['username' => $username, 'error' => $e->getMessage()]);
        return false;
    }
}

/**
 * Check if email exists
 * @param string $email Email to check
 * @param int $excludeUserId User ID to exclude from check (for updates)
 * @return bool True if email exists, false otherwise
 */
function emailExists($email, $excludeUserId = null) {
    try {
        $database = new Database();
        $conn = $database->getConnection();
        
        if (!$conn) {
            return false;
        }
        
        $sql = "SELECT id FROM users WHERE email = ?";
        $params = [$email];
        
        if ($excludeUserId) {
            $sql .= " AND id != ?";
            $params[] = $excludeUserId;
        }
        
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->rowCount() > 0;
        
    } catch (Exception $e) {
        logEvent('error', 'Error checking email existence', ['email' => $email, 'error' => $e->getMessage()]);
        return false;
    }
}
?>