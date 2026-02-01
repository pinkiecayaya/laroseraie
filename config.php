<?php
/**
 * Database Configuration for La Roseraie
 * This file contains database connection settings
 */

// Database credentials
define('DB_HOST', 'localhost');
define('DB_USER', 'root');           // Default XAMPP username
define('DB_PASS', '');               // Default XAMPP password (empty)
define('DB_NAME', 'la_roseraie');    // Database name

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset to UTF-8
$conn->set_charset("utf8mb4");

// Timezone setting
date_default_timezone_set('Asia/Jakarta');

/**
 * Function to sanitize input
 */
function sanitize_input($data) {
    global $conn;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $conn->real_escape_string($data);
}

/**
 * Function to generate order number
 */
function generate_order_number() {
    $date = date('Ymd');
    $random = rand(1000, 9999);
    return "ORD-{$date}-{$random}";
}

/**
 * Function to format currency (Indonesian Rupiah)
 */
function format_rupiah($amount) {
    return "Rp " . number_format($amount, 0, ',', '.');
}

/**
 * Function to format date
 */
function format_date($date) {
    return date('d M Y, H:i', strtotime($date));
}

/**
 * Function to get status badge color
 */
function get_status_color($status) {
    switch($status) {
        case 'pending':
            return '#ffc107'; // Yellow
        case 'processing':
            return '#17a2b8'; // Blue
        case 'completed':
            return '#28a745'; // Green
        case 'cancelled':
            return '#dc3545'; // Red
        default:
            return '#6c757d'; // Gray
    }
}

/**
 * Function to get status label
 */
function get_status_label($status) {
    switch($status) {
        case 'pending':
            return 'Pending';
        case 'processing':
            return 'Processing';
        case 'completed':
            return 'Completed';
        case 'cancelled':
            return 'Cancelled';
        default:
            return 'Unknown';
    }
}
?>