<?php
/**
 * Admin Authentication Check
 * Include this file at the top of admin pages to ensure user is logged in
 */

session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// Function to logout
function admin_logout() {
    session_destroy();
    header('Location: login.php');
    exit;
}
?>