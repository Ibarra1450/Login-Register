<?php
require_once 'config.php';

// Session timeout configuration (30 minutes)
define('SESSION_TIMEOUT', 1800); // 30 minutes in seconds

function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

/**
 * Check session timeout and update last activity
 */
function checkSessionTimeout() {
    if (isLoggedIn()) {
        if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT)) {
            // Session expired
            session_unset();
            session_destroy();
            setFlashMessage('Your session has expired. Please log in again.', 'error');
            header('Location: index.php');
            exit;
        }
        // Update last activity time
        $_SESSION['last_activity'] = time();
    }
}

/**
 * Redirect if not logged in
 */
function requireLogin() {
    checkSessionTimeout();
    
    if (!isLoggedIn()) {
        setFlashMessage('Please log in to access this page.', 'error');
        header('Location: index.php');
        exit;
    }
}

/**
 * Role-based access control
 */
function requireRole($requiredRole) {
    requireLogin();
    
    if ($_SESSION['role'] !== $requiredRole) {
        setFlashMessage('You do not have permission to access this page.', 'error');
        
        // Redirect to appropriate dashboard
        if ($_SESSION['role'] === 'admin') {
            header('Location: dashboard_Admin.php');
        } else {
            header('Location: dashboard_User.php');
        }
        exit;
    }
}

/**
 * Generate a CSRF token and store it in the session
 */
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verifyCSRFToken($token) {
    if (!isset($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']) {
        die('Invalid CSRF token');
    }
}

/**
 * Basic input sanitization
 */
function sanitizeInput($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Set a flash message (will be shown in the chocolate bar)
 */
function setFlashMessage($message, $type = 'success') {
    $_SESSION['message'] = $message;
    $_SESSION['message_type'] = $type;
}

/**
 * Get user by email from specific table
 */
function getUserByEmail($email, $table) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT id, username, email, password FROM $table WHERE email = ?");
    $stmt->execute([$email]);
    return $stmt->fetch();
}

/**
 * Check if username or email exists in specific table
 */
function userExists($username, $email, $table) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT id FROM $table WHERE username = ? OR email = ?");
    $stmt->execute([$username, $email]);
    return $stmt->fetch() !== false;
}

/**
 * Log user activity
 */
function logActivity($userId, $role, $action) {
    // You can implement logging to database or file here
    $logEntry = date('Y-m-d H:i:s') . " - User ID: $userId, Role: $role, Action: $action" . PHP_EOL;
    file_put_contents('activity.log', $logEntry, FILE_APPEND);
}
?>