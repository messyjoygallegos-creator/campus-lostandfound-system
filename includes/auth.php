<?php
/**
 * Authentication and authorization helpers.
 * Functions: requireLogin(), requireRole(), isLoggedIn(), getCurrentUser()
 */

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
        ini_set('session.cookie_secure', 1);
    }
    session_start();
}

/**
 * Require the user to be logged in. Redirect to login page if not.
 */
function requireLogin()
{
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['error_msg'] = 'Please log in to access this page.';
        header('Location: ' . getBasePath() . 'login.php');
        exit;
    }
}

/**
 * Require a specific role. Redirect to dashboard if user lacks permission.
 */
function requireRole($role)
{
    requireLogin();
    if ($_SESSION['role'] !== $role) {
        $_SESSION['error_msg'] = 'You do not have permission to access this page.';
        $redirect = ($_SESSION['role'] === 'security') ? '/admin/dashboard.php' : '/user/dashboard.php';
        header('Location: ' . getBasePath() . ltrim($redirect, '/'));
        exit;
    }
}

/**
 * Check if a user is logged in.
 */
function isLoggedIn()
{
    return isset($_SESSION['user_id']);
}

/**
 * Get the current user's data from the database.
 */
function getCurrentUser($pdo)
{
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT id, full_name, email, role, student_id, department, phone, created_at FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

/**
 * Generate a CSRF token and store it in session.
 */
function generateCSRFToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate a submitted CSRF token.
 */
function validateCSRFToken($token)
{
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Get the base path for redirects based on current directory depth.
 */
function getBasePath()
{
    return '/Lost_and_Found_System/';
}

/**
 * Generate a unique tracking number for lost items.
 */
function generateTrackingNumber($pdo)
{
    $year = date('Y');
    do {
        $random = str_pad(random_int(0, 99999), 5, '0', STR_PAD_LEFT);
        $tracking = "LF-{$year}-{$random}";
        $stmt = $pdo->prepare('SELECT id FROM lost_items WHERE tracking_number = ?');
        $stmt->execute([$tracking]);
    } while ($stmt->fetch());

    return $tracking;
}
