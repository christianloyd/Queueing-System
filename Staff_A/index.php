<?php
// Staff authentication and entry point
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

// Redirect based on staff role
switch ($staff['role']) {
    case 'staff_a':
        header('Location: dashboard_a.php');
        break;
    case 'staff_b':
        header('Location: dashboard_b.php');
        break;
    case 'staff_c':
        header('Location: dashboard_c.php');
        break;
    case 'staff_d':
        header('Location: dashboard_d.php');
        break;
    default:
        header('Location: login.php');
        break;
}
exit;
?>