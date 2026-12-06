<?php
/**
 * Authentication and Session Management
 * Crime Management System
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

/**
 * Check if a user is currently logged in
 * @return bool
 */
function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current logged in user's ID
 * @return int|null
 */
function get_current_user_id() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current logged in user's Role ('citizen', 'police', 'admin')
 * @return string|null
 */
function get_current_user_role() {
    return $_SESSION['user_role'] ?? null;
}

/**
 * Get current user session array
 * @return array
 */
function get_current_user_session() {
    return [
        'id' => $_SESSION['user_id'] ?? null,
        'name' => $_SESSION['user_name'] ?? 'User',
        'email' => $_SESSION['user_email'] ?? '',
        'role' => $_SESSION['user_role'] ?? '',
        'station' => $_SESSION['user_station'] ?? '',
        'badge' => $_SESSION['user_badge'] ?? ''
    ];
}

/**
 * Fetch full current user record from database
 * @return array|false
 */
function get_current_user_record() {
    if (!is_logged_in()) {
        return false;
    }
    $db = getDBConnection();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([get_current_user_id()]);
    return $stmt->fetch();
}

/**
 * Enforce authentication and role checking on protected pages
 * @param array|string $allowed_roles
 */
function require_login($allowed_roles = []) {
    if (!is_logged_in()) {
        $_SESSION['flash_error'] = 'Please log in to access this page.';
        header('Location: ../login.php');
        exit;
    }

    if (!empty($allowed_roles)) {
        if (is_string($allowed_roles)) {
            $allowed_roles = [$allowed_roles];
        }
        $user_role = get_current_user_role();
        if (!in_array($user_role, $allowed_roles)) {
            $_SESSION['flash_error'] = 'Unauthorized access: You do not have permission to view this section.';
            
            // Redirect based on actual role
            if ($user_role === 'citizen') {
                header('Location: ../citizen/dashboard.php');
            } elseif ($user_role === 'police') {
                header('Location: ../police/dashboard.php');
            } elseif ($user_role === 'admin') {
                header('Location: ../admin/dashboard.php');
            } else {
                header('Location: ../index.php');
            }
            exit;
        }
    }
}

/**
 * Log in a user by populating session
 * @param array $user
 */
function login_user($user) {
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_station'] = $user['police_station'] ?? '';
    $_SESSION['user_badge'] = $user['badge_number'] ?? '';
}

/**
 * Logout and clear session
 */
function logout_user() {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
}

/**
 * Generate or get CSRF token
 * @return string
 */
function get_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate CSRF token
 * @param string $token
 * @return bool
 */
function verify_csrf_token($token) {
    if (!isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}
