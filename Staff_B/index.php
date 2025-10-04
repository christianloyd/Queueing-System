<?php
// Staff B entry point
session_start();
define('QMS_ACCESS', true);
require_once '../config/db.php';
require_once '../includes/staff_functions.php';

// Check if staff is logged in
if (!isset($_SESSION['staff_id'])) {
    header('Location: login.php');
    exit;
}

// Get staff information
$staff = getStaffById($_SESSION['staff_id']);
if (!$staff) {
    session_destroy();
    header('Location: login.php');
    exit;
}

// Redirect to dashboard if Staff B
if ($staff['role'] === 'staff_b') {
    header('Location: dashboard_b.php');
} else {
    header('Location: login.php');
}
exit;
?>
