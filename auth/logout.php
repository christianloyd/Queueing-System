<?php
// Start session
session_start();

// Include database functions if user is logged in
if (isset($_SESSION['user_id'])) {
    define('QMS_ACCESS', true);
    require_once '../config/db.php';
    
    // Log logout activity
    logUserActivity($_SESSION['user_id'], 'logout', $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '');
    
    // Destroy session in database
    destroySession(session_id());
}

// Clear all session variables
$_SESSION = array();

// Destroy the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Redirect to login page
header('Location: login.php?msg=logged_out');
exit;
?>